<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Booking lifecycle: hold, confirm, cancel, expire (requirements 7-9, 13, 14).
 */
final class BookingService
{
    /**
     * Release every hold whose timer ran out.
     *
     * @param int|null $showtimeId limit to one showtime
     */
    public function expireHolds(?int $showtimeId = null): int
    {
        $sql = "SELECT booking_id FROM booking WHERE status = 'PendingPayment' AND hold_expires_at IS NOT NULL AND hold_expires_at < NOW()";
        $params = [];
        if ($showtimeId !== null) {
            $sql .= ' AND showtime_id = ?';
            $params[] = $showtimeId;
        }
        $ids = array_column(DB::all($sql, $params), 'booking_id');
        if ($ids === []) {
            return 0;
        }

        foreach ($ids as $bookingId) {
            DB::tx(static function () use ($bookingId): void {
                DB::run(
                    "UPDATE booking_seat SET status = 'Released' WHERE booking_id = ? AND status = 'Locked'",
                    [$bookingId]
                );
                DB::run(
                    "UPDATE booking SET status = 'Expired', updated_at = NOW() WHERE booking_id = ? AND status = 'PendingPayment'",
                    [$bookingId]
                );
            });
        }
        return count($ids);
    }

    /**
     * Create a booking and hold all requested seats, or hold none of them.
     *
     * @param array<int,int> $seatIds
     * @return array{ok:bool,message:string,reference:?string,booking_id:?int}
     */
    public function create(int $showtimeId, array $seatIds, ?int $customerId, ?int $employeeId = null): array
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));
        $max     = (int) Config::get('booking.max_seats_per_booking', 10);

        if ($seatIds === []) {
            return ['ok' => false, 'message' => 'Please choose at least one seat.', 'reference' => null, 'booking_id' => null];
        }
        if (count($seatIds) > $max) {
            return ['ok' => false, 'message' => 'You can book between 1 and ' . $max . ' seats.', 'reference' => null, 'booking_id' => null];
        }

        $this->expireHolds($showtimeId);

        $showtime = DB::one(
            "SELECT s.*, m.duration FROM showtime s JOIN movie m ON m.movie_id = s.movie_id WHERE s.showtime_id = ?",
            [$showtimeId]
        );
        if ($showtime === null) {
            return ['ok' => false, 'message' => 'Showtime not found.', 'reference' => null, 'booking_id' => null];
        }
        if ($showtime['status'] !== 'Scheduled' || strtotime((string) $showtime['start_time']) <= time()) {
            return ['ok' => false, 'message' => 'This showtime is no longer on sale.', 'reference' => null, 'booking_id' => null];
        }

        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
        $seatRows = DB::all(
            "SELECT st.*, h.branch_id
               FROM seat st
               JOIN hall h ON h.hall_id = st.hall_id
              WHERE st.seat_id IN ($placeholders)",
            $seatIds
        );
        if (count($seatRows) !== count($seatIds)) {
            return ['ok' => false, 'message' => 'One of the selected seats does not exist.', 'reference' => null, 'booking_id' => null];
        }
        foreach ($seatRows as $seat) {
            if ((int) $seat['hall_id'] !== (int) $showtime['hall_id']) {
                return ['ok' => false, 'message' => 'Selected seats belong to a different hall.', 'reference' => null, 'booking_id' => null];
            }
            if ((int) $seat['blocked'] === 1) {
                return ['ok' => false, 'message' => 'Seat ' . $seat['row_label'] . $seat['seat_number'] . ' is blocked.', 'reference' => null, 'booking_id' => null];
            }
        }

        $taken = DB::all(
            "SELECT seat_id FROM booking_seat
              WHERE showtime_id = ? AND status IN ('Locked','Sold') AND seat_id IN ($placeholders)",
            array_merge([$showtimeId], $seatIds)
        );
        if ($taken !== []) {
            return ['ok' => false, 'message' => 'One of the selected seats is no longer available. The seat map has been refreshed.', 'reference' => null, 'booking_id' => null];
        }

        $seatLock = new SeatLockService();
        $prices   = [];
        $total    = 0.0;
        foreach ($seatRows as $seat) {
            $price = $seatLock->priceFor($showtime, $seat);
            $prices[(int) $seat['seat_id']] = $price;
            $total += $price;
        }

        $holdMinutes = (int) Config::get('booking.hold_minutes', 10);
        $reference   = $this->newReference();

        try {
            $bookingId = DB::tx(function () use ($showtimeId, $customerId, $employeeId, $prices, $total, $holdMinutes, $reference) {
                $bookingId = DB::insert(
                    "INSERT INTO booking (reference, customer_id, employee_id, showtime_id, status, total_amount, hold_expires_at, created_at)
                     VALUES (?, ?, ?, ?, 'PendingPayment', ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), NOW())",
                    [$reference, $customerId, $employeeId, $showtimeId, $total, $holdMinutes]
                );
                (new SeatLockService())->lockSeats($bookingId, $showtimeId, $prices);
                return $bookingId;
            });
        } catch (\Throwable $e) {
            if (DB::isDuplicateKey($e)) {
                return ['ok' => false, 'message' => 'Seat no longer available. Another customer just took it.', 'reference' => null, 'booking_id' => null];
            }
            throw $e;
        }

        return ['ok' => true, 'message' => 'Seats held for ' . $holdMinutes . ' minutes.', 'reference' => $reference, 'booking_id' => (int) $bookingId];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function findByReference(string $reference): ?array
    {
        return DB::one(
            "SELECT b.*, s.start_time, s.base_price, s.status AS showtime_status, s.movie_id,
                    m.title, m.duration, m.poster_url, m.age_rating, m.language,
                    h.name AS hall_name, h.hall_id, br.name AS branch_name, br.city, br.branch_id,
                    c.code AS coupon_code, c.discount_percent,
                    u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    e.name AS employee_name
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
               LEFT JOIN coupon c ON c.coupon_id = b.coupon_id
               LEFT JOIN user u ON u.user_id = b.customer_id
               LEFT JOIN user e ON e.user_id = b.employee_id
              WHERE b.reference = ?",
            [$reference]
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function seats(int $bookingId): array
    {
        return DB::all(
            "SELECT bs.*, st.row_label, st.seat_number, st.type, t.qr_token, t.status AS ticket_status, t.used_at
               FROM booking_seat bs
               JOIN seat st ON st.seat_id = bs.seat_id
               LEFT JOIN ticket t ON t.booking_seat_id = bs.booking_seat_id
              WHERE bs.booking_id = ?
              ORDER BY st.row_label, st.seat_number",
            [$bookingId]
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function payments(int $bookingId): array
    {
        return DB::all('SELECT * FROM payment WHERE booking_id = ? ORDER BY payment_id', [$bookingId]);
    }

    /**
     * Apply a coupon code to a pending booking.
     *
     * @return array{ok:bool,message:string}
     */
    public function applyCoupon(int $bookingId, string $code): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['ok' => false, 'message' => 'Enter a coupon code.'];
        }

        $coupon = DB::one('SELECT * FROM coupon WHERE code = ?', [$code]);
        if ($coupon === null) {
            return ['ok' => false, 'message' => 'This coupon code does not exist.'];
        }
        if ($coupon['expiry_date'] !== null && strtotime((string) $coupon['expiry_date'] . ' 23:59:59') < time()) {
            return ['ok' => false, 'message' => 'This coupon has expired.'];
        }
        if ((int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'message' => 'This coupon reached its usage limit.'];
        }

        $booking = DB::one('SELECT * FROM booking WHERE booking_id = ?', [$bookingId]);
        if ($booking === null || $booking['status'] !== 'PendingPayment') {
            return ['ok' => false, 'message' => 'Coupons can only be applied to a pending booking.'];
        }

        $seatsTotal = (float) DB::value('SELECT COALESCE(SUM(price),0) FROM booking_seat WHERE booking_id = ?', [$bookingId]);
        $discount   = round($seatsTotal * (int) $coupon['discount_percent'] / 100, 2);
        $total      = max(0, round($seatsTotal - $discount, 2));

        DB::run('UPDATE booking SET coupon_id = ?, total_amount = ?, updated_at = NOW() WHERE booking_id = ?', [$coupon['coupon_id'], $total, $bookingId]);

        return ['ok' => true, 'message' => 'Coupon applied: ' . (int) $coupon['discount_percent'] . '% off.'];
    }

    /**
     * Confirm a paid booking: seats become Sold and tickets are issued.
     */
    public function confirm(int $bookingId): bool
    {
        $confirmed = DB::tx(static function () use ($bookingId): bool {
            $booking = DB::one('SELECT * FROM booking WHERE booking_id = ? FOR UPDATE', [$bookingId]);
            if ($booking === null || $booking['status'] !== 'PendingPayment') {
                return false;
            }
            DB::run(
                "UPDATE booking SET status = 'Confirmed', hold_expires_at = NULL, updated_at = NOW() WHERE booking_id = ?",
                [$bookingId]
            );
            DB::run("UPDATE booking_seat SET status = 'Sold' WHERE booking_id = ? AND status = 'Locked'", [$bookingId]);
            if ($booking['coupon_id'] !== null) {
                DB::run('UPDATE coupon SET used_count = used_count + 1 WHERE coupon_id = ?', [$booking['coupon_id']]);
            }
            (new TicketService())->generateForBooking($bookingId);
            return true;
        });

        if ($confirmed) {
            (new NotificationService())->sendTickets($bookingId);
        }
        return $confirmed;
    }

    /**
     * Refund policy (requirement 13).
     *
     * @param array<string,mixed> $booking
     * @return array{allowed:bool,percent:int,amount:float,reason:string}
     */
    public function quoteCancel(array $booking): array
    {
        $amount = (float) $booking['total_amount'];

        if (!in_array($booking['status'], ['Confirmed', 'RefundPending'], true)) {
            return ['allowed' => false, 'percent' => 0, 'amount' => 0.0, 'reason' => 'Only a confirmed booking can be cancelled.'];
        }

        $usedTickets = (int) DB::value(
            "SELECT COUNT(*) FROM ticket t JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
              WHERE bs.booking_id = ? AND t.status = 'Used'",
            [$booking['booking_id']]
        );
        if ($usedTickets > 0) {
            return ['allowed' => false, 'percent' => 0, 'amount' => 0.0, 'reason' => 'A ticket from this booking was already used at the entrance.'];
        }

        if ((int) $booking['full_refund_allowed'] === 1) {
            return ['allowed' => true, 'percent' => 100, 'amount' => $amount, 'reason' => 'The cinema changed or cancelled the show, so the refund is 100%.'];
        }

        $hoursLeft = (strtotime((string) $booking['start_time']) - time()) / 3600;

        if ($hoursLeft >= 24) {
            return ['allowed' => true, 'percent' => 100, 'amount' => $amount, 'reason' => 'Cancelled 24 hours or more before the show: 100% refund.'];
        }
        if ($hoursLeft >= 2) {
            $refund = round($amount * 0.5, 2);
            return ['allowed' => true, 'percent' => 50, 'amount' => $refund, 'reason' => 'Cancelled between 2 and 24 hours before the show: 50% refund.'];
        }

        return ['allowed' => false, 'percent' => 0, 'amount' => 0.0, 'reason' => 'Less than 2 hours before the show: cancellation is not allowed.'];
    }

    /**
     * Cancel a booking, void its tickets, release its seats and refund what the policy allows.
     *
     * @return array{ok:bool,message:string,refund:float}
     */
    public function cancel(int $bookingId, ?int $actorUserId, string $reason, bool $forceFullRefund = false): array
    {
        $booking = DB::one(
            "SELECT b.*, s.start_time FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id WHERE b.booking_id = ?",
            [$bookingId]
        );
        if ($booking === null) {
            return ['ok' => false, 'message' => 'Booking not found.', 'refund' => 0.0];
        }
        if ($forceFullRefund && (int) $booking['full_refund_allowed'] === 0) {
            DB::run('UPDATE booking SET full_refund_allowed = 1 WHERE booking_id = ?', [$bookingId]);
            $booking['full_refund_allowed'] = 1;
        }

        $quote = $this->quoteCancel($booking);
        if (!$quote['allowed']) {
            return ['ok' => false, 'message' => $quote['reason'], 'refund' => 0.0];
        }

        $refundAmount = (float) $quote['amount'];

        DB::tx(static function () use ($bookingId, $refundAmount): void {
            DB::run("UPDATE ticket t JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
                        SET t.status = 'Cancelled'
                      WHERE bs.booking_id = ? AND t.status = 'Valid'", [$bookingId]);
            DB::run("UPDATE booking_seat SET status = 'Released' WHERE booking_id = ?", [$bookingId]);
            DB::run(
                "UPDATE booking SET status = ?, updated_at = NOW() WHERE booking_id = ?",
                [$refundAmount > 0 ? 'RefundPending' : 'Cancelled', $bookingId]
            );
        });

        if ($refundAmount > 0) {
            (new PaymentService())->refund($bookingId, $refundAmount);
            DB::run("UPDATE booking SET status = 'Refunded', updated_at = NOW() WHERE booking_id = ?", [$bookingId]);
        }

        (new NotificationService())->notify(
            $booking['customer_id'] !== null ? (int) $booking['customer_id'] : null,
            $bookingId,
            'Booking ' . $booking['reference'] . ' cancelled',
            'Your booking was cancelled (' . $reason . '). Refund: ' . money($refundAmount) . '.'
        );

        return [
            'ok'      => true,
            'message' => $refundAmount > 0
                ? 'Booking cancelled. Refund of ' . money($refundAmount) . ' issued.'
                : 'Booking cancelled. No refund was due under the cancellation policy.',
            'refund'  => $refundAmount,
        ];
    }

    /**
     * Booking history for one customer.
     *
     * @return array{upcoming:array<int,array<string,mixed>>,past:array<int,array<string,mixed>>}
     */
    public function history(int $customerId): array
    {
        $rows = DB::all(
            "SELECT b.*, s.start_time, m.title, m.poster_url, h.name AS hall_name, br.name AS branch_name,
                    (SELECT COUNT(*) FROM booking_seat bs WHERE bs.booking_id = b.booking_id AND bs.status <> 'Released') AS seat_count,
                    (SELECT COUNT(*) FROM ticket t JOIN booking_seat bs2 ON bs2.booking_seat_id = t.booking_seat_id
                      WHERE bs2.booking_id = b.booking_id AND t.status = 'Valid') AS valid_tickets
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
              WHERE b.customer_id = ?
              ORDER BY s.start_time DESC",
            [$customerId]
        );

        $upcoming = [];
        $past     = [];
        foreach ($rows as $row) {
            if (strtotime((string) $row['start_time']) >= time() && in_array($row['status'], ['PendingPayment', 'Confirmed'], true)) {
                $upcoming[] = $row;
            } else {
                $past[] = $row;
            }
        }
        return ['upcoming' => $upcoming, 'past' => $past];
    }

    /**
     * Mark confirmed bookings whose show already ended as completed (called by the job).
     */
    public function completePastBookings(): int
    {
        return DB::run(
            "UPDATE booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
                SET b.status = 'Completed'
              WHERE b.status = 'Confirmed'
                AND DATE_ADD(s.start_time, INTERVAL m.duration MINUTE) < NOW()"
        );
    }

    private function newReference(): string
    {
        do {
            $reference = 'BK' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $exists = DB::value('SELECT booking_id FROM booking WHERE reference = ?', [$reference]);
        } while ($exists !== null);
        return $reference;
    }
}
