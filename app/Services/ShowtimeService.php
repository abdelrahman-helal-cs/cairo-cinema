<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Showtime scheduling: overlap detection with the cleaning interval, rescheduling and
 * cancellation with the follow-up work on affected bookings (requirement 6).
 */
final class ShowtimeService
{
    /**
     * @param array<string,mixed> $input movie_id, hall_id, start_time, base_price
     * @param int|null            $ignoreShowtimeId when editing an existing showtime
     * @return array{ok:bool,errors:array<string,string>,showtime_id?:int}
     */
    public function save(array $input, ?int $ignoreShowtimeId = null): array
    {
        $movieId = (int) ($input['movie_id'] ?? 0);
        $hallId  = (int) ($input['hall_id'] ?? 0);
        $start   = trim((string) ($input['start_time'] ?? ''));
        $price   = (float) ($input['base_price'] ?? 0);

        $errors = [];
        $movie  = DB::one('SELECT * FROM movie WHERE movie_id = ?', [$movieId]);
        $hall   = DB::one('SELECT * FROM hall WHERE hall_id = ?', [$hallId]);

        if ($movie === null) {
            $errors['movie_id'] = 'Choose a movie.';
        }
        if ($hall === null) {
            $errors['hall_id'] = 'Choose a hall.';
        }
        $startTs = $start !== '' ? strtotime(str_replace('T', ' ', $start)) : false;
        if ($startTs === false) {
            $errors['start_time'] = 'Enter a valid start date and time.';
        }
        if ($price <= 0) {
            $errors['base_price'] = 'Base price must be greater than zero.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $startSql = date('Y-m-d H:i:s', (int) $startTs);
        $conflict = $this->findConflict($hallId, $startSql, (int) $movie['duration'], $ignoreShowtimeId);
        if ($conflict !== null) {
            return [
                'ok'     => false,
                'errors' => ['start_time' => 'This hall already has "' . $conflict['title'] . '" at '
                    . date('H:i', strtotime((string) $conflict['start_time']))
                    . '. Keep the ' . (int) Config::get('booking.cleaning_minutes', 20) . '-minute cleaning gap between shows.'],
            ];
        }

        if ($ignoreShowtimeId !== null) {
            DB::run(
                'UPDATE showtime SET movie_id = ?, hall_id = ?, start_time = ?, base_price = ? WHERE showtime_id = ?',
                [$movieId, $hallId, $startSql, $price, $ignoreShowtimeId]
            );
            $this->notifyReschedule($ignoreShowtimeId);
            return ['ok' => true, 'errors' => [], 'showtime_id' => $ignoreShowtimeId];
        }

        $id = DB::insert(
            "INSERT INTO showtime (movie_id, hall_id, start_time, base_price, status) VALUES (?, ?, ?, ?, 'Scheduled')",
            [$movieId, $hallId, $startSql, $price]
        );
        return ['ok' => true, 'errors' => [], 'showtime_id' => $id];
    }

    /**
     * A showtime conflicts when its occupied window (movie + cleaning gap) overlaps another one.
     *
     * @return array<string,mixed>|null
     */
    public function findConflict(int $hallId, string $startSql, int $duration, ?int $ignoreShowtimeId = null): ?array
    {
        $cleaning = (int) Config::get('booking.cleaning_minutes', 20);
        $sql = "SELECT s.showtime_id, s.start_time, m.title, m.duration
                  FROM showtime s
                  JOIN movie m ON m.movie_id = s.movie_id
                 WHERE s.hall_id = ? AND s.status = 'Scheduled'";
        $params = [$hallId];
        if ($ignoreShowtimeId !== null) {
            $sql .= ' AND s.showtime_id <> ?';
            $params[] = $ignoreShowtimeId;
        }

        $newStart = strtotime($startSql);
        $newEnd   = $newStart + ($duration + $cleaning) * 60;

        foreach (DB::all($sql, $params) as $existing) {
            $existingStart = strtotime((string) $existing['start_time']);
            $existingEnd   = $existingStart + ((int) $existing['duration'] + $cleaning) * 60;
            if ($existingStart < $newEnd && $newStart < $existingEnd) {
                return $existing;
            }
        }
        return null;
    }

    /**
     * Cancel a showtime: paid bookings are cancelled with a full refund, unpaid holds expire.
     *
     * @return array{cancelled_bookings:int,refunded_amount:float}
     */
    public function cancel(int $showtimeId): array
    {
        $bookingService = new BookingService();
        $bookingService->expireHolds($showtimeId);

        $bookingIds = array_column(
            DB::all("SELECT booking_id FROM booking WHERE showtime_id = ? AND status IN ('Confirmed','PaymentProcessing')", [$showtimeId]),
            'booking_id'
        );

        DB::run("UPDATE showtime SET status = 'Cancelled' WHERE showtime_id = ?", [$showtimeId]);

        $refunded = 0.0;
        foreach ($bookingIds as $bookingId) {
            $result = $bookingService->cancel((int) $bookingId, null, 'Show cancelled by the cinema', true);
            if (!empty($result['refund'])) {
                $refunded += (float) $result['refund'];
            }
        }

        return ['cancelled_bookings' => count($bookingIds), 'refunded_amount' => $refunded];
    }

    private function notifyReschedule(int $showtimeId): void
    {
        $notifier = new NotificationService();
        $rows = DB::all(
            "SELECT b.booking_id, b.reference, u.user_id, u.email, m.title, s.start_time, h.name AS hall_name, br.name AS branch_name
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
               LEFT JOIN user u ON u.user_id = b.customer_id
              WHERE b.showtime_id = ? AND b.status IN ('Confirmed','PendingPayment')",
            [$showtimeId]
        );
        foreach ($rows as $row) {
            $notifier->notify(
                $row['user_id'] !== null ? (int) $row['user_id'] : null,
                (int) $row['booking_id'],
                'Showtime changed for booking ' . $row['reference'],
                'The showtime for ' . $row['title'] . ' at ' . $row['branch_name'] . ' / ' . $row['hall_name']
                . ' is now ' . dt((string) $row['start_time']) . '. Your tickets stay valid; you may cancel for a full refund.'
            );
        }
    }

    /**
     * Mark past showtimes as finished (called by the expiry job).
     */
    public function finishPastShowtimes(): int
    {
        return DB::run(
            "UPDATE showtime s
               JOIN movie m ON m.movie_id = s.movie_id
                SET s.status = 'Finished'
              WHERE s.status = 'Scheduled'
                AND DATE_ADD(s.start_time, INTERVAL m.duration MINUTE) < NOW()"
        );
    }
}
