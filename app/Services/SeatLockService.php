<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Seat map, seat prices and the temporary reservation (hold) of seats.
 *
 * The database unique index on BOOKING_SEAT.active_key is what guarantees a seat can never
 * be locked or sold twice for the same showtime, even when two customers click at once.
 */
final class SeatLockService
{
    /**
     * Seat map of a showtime with the state of every seat.
     *
     * @return array<string,mixed>|null
     */
    public function seatMap(int $showtimeId): ?array
    {
        $showtime = DB::one(
            "SELECT s.showtime_id, s.start_time, s.base_price, s.status, s.movie_id,
                    m.title, m.duration, m.poster_url, m.age_rating, m.language,
                    h.hall_id, h.name AS hall_name,
                    b.branch_id, b.name AS branch_name, b.city
               FROM showtime s
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch b ON b.branch_id = h.branch_id
              WHERE s.showtime_id = ?",
            [$showtimeId]
        );
        if ($showtime === null) {
            return null;
        }

        (new BookingService())->expireHolds($showtimeId);

        $seats = DB::all(
            "SELECT st.seat_id, st.row_label, st.seat_number, st.type, st.aisle_after, st.blocked,
                    (SELECT bs.status FROM booking_seat bs
                      WHERE bs.seat_id = st.seat_id AND bs.showtime_id = ?
                        AND bs.status IN ('Locked','Sold') LIMIT 1) AS lock_status
               FROM seat st
              WHERE st.hall_id = ?
              ORDER BY st.row_label, st.seat_number",
            [$showtimeId, $showtime['hall_id']]
        );

        $rows = [];
        foreach ($seats as $seat) {
            if ((int) $seat['blocked'] === 1) {
                $state = 'Blocked';
            } elseif ($seat['lock_status'] !== null) {
                $state = $seat['lock_status']; // Locked or Sold
            } else {
                $state = 'Available';
            }
            $rowKey = (string) $seat['row_label'];
            if (!isset($rows[$rowKey])) {
                $rows[$rowKey] = [];
            }
            $rows[$rowKey][] = [
                'seat_id'     => (int) $seat['seat_id'],
                'row_label'   => $rowKey,
                'seat_number' => (int) $seat['seat_number'],
                'type'        => (string) $seat['type'],
                'aisle_after' => (int) $seat['aisle_after'] === 1,
                'state'       => $state,
                'price'       => $this->priceFor($showtime, $seat),
            ];
        }

        $showtime['rows'] = $rows;
        return $showtime;
    }

    /**
     * @param array<string,mixed> $showtime
     * @param array<string,mixed> $seat
     */
    public function priceFor(array $showtime, array $seat): float
    {
        $base      = (float) $showtime['base_price'];
        $multiplier = (string) $seat['type'] === 'VIP' ? (float) Config::get('booking.vip_multiplier', 1.5) : 1.0;
        return round($base * $multiplier, 2);
    }

    /**
     * Suggest N free neighbouring seats in one row, never crossing an aisle.
     *
     * @param array<string,mixed> $map result of seatMap()
     * @return array<int,int> seat ids (empty when no block fits)
     */
    public function suggestAdjacent(array $map, int $count): array
    {
        foreach ($map['rows'] as $rowSeats) {
            $block = [];
            foreach ($rowSeats as $seat) {
                if ($seat['state'] === 'Available') {
                    $block[] = $seat;
                } else {
                    $block = [];
                }

                if (count($block) === $count) {
                    return array_column($block, 'seat_id');
                }

                if ($seat['aisle_after']) {
                    $block = [];
                }
            }
        }
        return [];
    }

    /**
     * Reserve seats for a booking inside the caller's transaction.
     *
     * @param array<int,float> $seatPrices seat_id => price
     * @throws SeatUnavailableException
     */
    public function lockSeats(int $bookingId, int $showtimeId, array $seatPrices): void
    {
        foreach ($seatPrices as $seatId => $price) {
            DB::insert(
                "INSERT INTO booking_seat (booking_id, showtime_id, seat_id, price, status) VALUES (?, ?, ?, ?, 'Locked')",
                [$bookingId, $showtimeId, $seatId, $price]
            );
        }
    }
}
