<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Sales, revenue, refunds and occupancy reports (requirement 17).
 */
final class ReportService
{
    /**
     * @param array<string,mixed> $filters from, to, branch_id, movie_id
     * @return array<string,mixed>
     */
    public function summary(array $filters): array
    {
        $where  = "p.status IN ('Success','Refunded')";
        $params = [];
        $where .= ' AND DATE(p.created_at) BETWEEN :from AND :to';
        $params['from'] = $filters['from'];
        $params['to']   = $filters['to'];
        if (!empty($filters['branch_id'])) {
            $where .= ' AND h.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['movie_id'])) {
            $where .= ' AND s.movie_id = :movie_id';
            $params['movie_id'] = (int) $filters['movie_id'];
        }

        $money = DB::one(
            "SELECT COALESCE(SUM(p.amount),0) AS gross,
                    COALESCE(SUM(p.refund_amount),0) AS refunds,
                    COUNT(*) AS payments
               FROM payment p
               JOIN booking b ON b.booking_id = p.booking_id
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN hall h ON h.hall_id = s.hall_id
              WHERE $where",
            $params
        );

        $bookingsWhere = "DATE(b.created_at) BETWEEN :from AND :to AND b.status IN ('Confirmed','Completed','Refunded','RefundPending')";
        $bookingParams = ['from' => $filters['from'], 'to' => $filters['to']];
        if (!empty($filters['branch_id'])) {
            $bookingsWhere .= ' AND h.branch_id = :branch_id';
            $bookingParams['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['movie_id'])) {
            $bookingsWhere .= ' AND s.movie_id = :movie_id';
            $bookingParams['movie_id'] = (int) $filters['movie_id'];
        }

        $bookings = DB::one(
            "SELECT COUNT(DISTINCT b.booking_id) AS bookings,
                    COALESCE(SUM((SELECT COUNT(*) FROM booking_seat bs WHERE bs.booking_id = b.booking_id AND bs.status = 'Sold')),0) AS seats
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN hall h ON h.hall_id = s.hall_id
              WHERE $bookingsWhere",
            $bookingParams
        );

        return [
            'gross'    => (float) ($money['gross'] ?? 0),
            'refunds'  => (float) ($money['refunds'] ?? 0),
            'net'      => (float) ($money['gross'] ?? 0) - (float) ($money['refunds'] ?? 0),
            'payments' => (int) ($money['payments'] ?? 0),
            'bookings' => (int) ($bookings['bookings'] ?? 0),
            'seats'    => (int) ($bookings['seats'] ?? 0),
        ];
    }

    /**
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public function byDay(array $filters): array
    {
        $where  = "p.status IN ('Success','Refunded') AND DATE(p.created_at) BETWEEN :from AND :to";
        $params = ['from' => $filters['from'], 'to' => $filters['to']];
        if (!empty($filters['branch_id'])) {
            $where .= ' AND h.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['movie_id'])) {
            $where .= ' AND s.movie_id = :movie_id';
            $params['movie_id'] = (int) $filters['movie_id'];
        }

        return DB::all(
            "SELECT DATE(p.created_at) AS day,
                    COUNT(*) AS payments,
                    SUM(p.amount) AS gross,
                    SUM(COALESCE(p.refund_amount,0)) AS refunds
               FROM payment p
               JOIN booking b ON b.booking_id = p.booking_id
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN hall h ON h.hall_id = s.hall_id
              WHERE $where
              GROUP BY DATE(p.created_at)
              ORDER BY day DESC",
            $params
        );
    }

    /**
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public function byMovie(array $filters): array
    {
        $where  = "p.status IN ('Success','Refunded') AND DATE(p.created_at) BETWEEN :from AND :to";
        $params = ['from' => $filters['from'], 'to' => $filters['to']];
        if (!empty($filters['branch_id'])) {
            $where .= ' AND h.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['movie_id'])) {
            $where .= ' AND s.movie_id = :movie_id';
            $params['movie_id'] = (int) $filters['movie_id'];
        }

        return DB::all(
            "SELECT m.title,
                    COUNT(*) AS payments,
                    SUM(p.amount) AS gross,
                    SUM(COALESCE(p.refund_amount,0)) AS refunds
               FROM payment p
               JOIN booking b ON b.booking_id = p.booking_id
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
              WHERE $where
              GROUP BY m.movie_id, m.title
              ORDER BY gross DESC",
            $params
        );
    }

    /**
     * Occupancy per showtime.
     *
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public function occupancy(array $filters): array
    {
        $where  = "DATE(s.start_time) BETWEEN :from AND :to AND s.status <> 'Cancelled'";
        $params = ['from' => $filters['from'], 'to' => $filters['to']];
        if (!empty($filters['branch_id'])) {
            $where .= ' AND h.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['movie_id'])) {
            $where .= ' AND s.movie_id = :movie_id';
            $params['movie_id'] = (int) $filters['movie_id'];
        }

        return DB::all(
            "SELECT s.showtime_id, s.start_time, m.title, h.name AS hall_name, br.name AS branch_name,
                    (SELECT COUNT(*) FROM seat st WHERE st.hall_id = h.hall_id AND st.blocked = 0) AS capacity,
                    (SELECT COUNT(*) FROM booking_seat bs WHERE bs.showtime_id = s.showtime_id AND bs.status = 'Sold') AS sold
               FROM showtime s
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
              WHERE $where
              ORDER BY s.start_time DESC
              LIMIT 100",
            $params
        );
    }
}
