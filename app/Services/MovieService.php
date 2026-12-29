<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Catalogue browsing: now showing / coming soon, search and filters (requirements 2 and 3).
 */
final class MovieService
{
    /**
     * @param array<string,mixed> $filters q, genre, language, branch, date
     * @return array<int,array<string,mixed>>
     */
    public function search(array $filters, string $status = 'NowShowing'): array
    {
        $sql = "SELECT m.*,
                       GROUP_CONCAT(DISTINCT g.genre ORDER BY g.genre SEPARATOR ', ') AS genres,
                       (SELECT MIN(s.start_time)
                          FROM showtime s
                          JOIN hall h ON h.hall_id = s.hall_id
                         WHERE s.movie_id = m.movie_id
                           AND s.status = 'Scheduled'
                           AND s.start_time >= NOW()) AS next_show,
                       (SELECT COUNT(*)
                          FROM showtime s
                          JOIN hall h ON h.hall_id = s.hall_id
                         WHERE s.movie_id = m.movie_id
                           AND s.status = 'Scheduled'
                           AND s.start_time >= NOW()) AS show_count
                  FROM movie m
                  LEFT JOIN movie_genre g ON g.movie_id = m.movie_id
                 WHERE m.status = :status";
        $params = ['status' => $status];

        if (!empty($filters['q'])) {
            $sql .= ' AND m.title LIKE :q';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['genre'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM movie_genre mg WHERE mg.movie_id = m.movie_id AND mg.genre = :genre)';
            $params['genre'] = $filters['genre'];
        }
        if (!empty($filters['language'])) {
            $sql .= ' AND m.language = :language';
            $params['language'] = $filters['language'];
        }
        if (!empty($filters['branch'])) {
            $sql .= " AND EXISTS (SELECT 1 FROM showtime s2 JOIN hall h2 ON h2.hall_id = s2.hall_id
                                   WHERE s2.movie_id = m.movie_id AND s2.status = 'Scheduled'
                                     AND h2.branch_id = :branch AND s2.start_time >= NOW())";
            $params['branch'] = (int) $filters['branch'];
        }
        if (!empty($filters['date'])) {
            $sql .= " AND EXISTS (SELECT 1 FROM showtime s3
                                   WHERE s3.movie_id = m.movie_id AND s3.status = 'Scheduled'
                                     AND DATE(s3.start_time) = :date)";
            $params['date'] = $filters['date'];
        }

        $sql .= ' GROUP BY m.movie_id ORDER BY m.title';

        return DB::all($sql, $params);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(int $movieId): ?array
    {
        $movie = DB::one('SELECT * FROM movie WHERE movie_id = ?', [$movieId]);
        if ($movie === null) {
            return null;
        }
        $movie['genres'] = array_column(DB::all('SELECT genre FROM movie_genre WHERE movie_id = ? ORDER BY genre', [$movieId]), 'genre');
        return $movie;
    }

    /**
     * Showtimes of one movie grouped by branch and date.
     *
     * @return array<int,array<string,mixed>>
     */
    public function showtimesByBranch(int $movieId, ?string $date = null): array
    {
        $sql = "SELECT s.showtime_id, s.start_time, s.base_price, s.status,
                       h.hall_id, h.name AS hall_name,
                       b.branch_id, b.name AS branch_name, b.city,
                       m.duration
                  FROM showtime s
                  JOIN hall h ON h.hall_id = s.hall_id
                  JOIN branch b ON b.branch_id = h.branch_id
                  JOIN movie m ON m.movie_id = s.movie_id
                 WHERE s.movie_id = ?
                   AND s.status = 'Scheduled'
                   AND s.start_time >= NOW()
                   AND b.active = 1";
        $params = [$movieId];
        if ($date !== null && $date !== '') {
            $sql .= ' AND DATE(s.start_time) = ?';
            $params[] = $date;
        }
        $sql .= ' ORDER BY b.name, s.start_time';

        $rows   = DB::all($sql, $params);
        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['branch_name'] . '|' . $row['branch_id'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'branch_id'   => $row['branch_id'],
                    'branch_name' => $row['branch_name'],
                    'city'        => $row['city'],
                    'dates'       => [],
                ];
            }
            $day = substr((string) $row['start_time'], 0, 10);
            $grouped[$key]['dates'][$day][] = $row;
        }

        return array_values($grouped);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function allShowtimesForMovie(int $movieId): array
    {
        return DB::all(
            "SELECT s.showtime_id, s.start_time, s.base_price, s.status, h.name AS hall_name,
                    b.name AS branch_name, b.city
               FROM showtime s
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch b ON b.branch_id = h.branch_id
              WHERE s.movie_id = ?
              ORDER BY s.start_time",
            [$movieId]
        );
    }

    /**
     * @return array<int,string>
     */
    public function genres(): array
    {
        return array_column(DB::all('SELECT DISTINCT genre FROM movie_genre ORDER BY genre'), 'genre');
    }

    /**
     * @return array<int,string>
     */
    public function languages(): array
    {
        return array_column(DB::all('SELECT DISTINCT language FROM movie ORDER BY language'), 'language');
    }
}
