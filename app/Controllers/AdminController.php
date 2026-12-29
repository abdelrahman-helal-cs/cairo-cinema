<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\View;
use App\Services\AuthService;
use App\Services\CatalogService;
use App\Services\ShowtimeService;

/**
 * Administrator dashboard (requirement 15) plus the Cinema Manager's showtime tools.
 * A Cinema Manager is limited to their own branch.
 */
final class AdminController extends Controller
{
    public function dashboard(): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $branchId = $this->scopeBranch();

        $bookingFilter = $branchId !== null ? ' AND br.branch_id = ' . (int) $branchId : '';

        $stats = [
            'movies'    => (int) DB::value('SELECT COUNT(*) FROM movie'),
            'branches'  => (int) DB::value('SELECT COUNT(*) FROM branch WHERE active = 1'),
            'halls'     => (int) DB::value("SELECT COUNT(*) FROM hall h JOIN branch b ON b.branch_id = h.branch_id WHERE b.active = 1" . ($branchId !== null ? ' AND b.branch_id = ' . (int) $branchId : '')),
            'showtimes' => (int) DB::value(
                "SELECT COUNT(*) FROM showtime s JOIN hall h ON h.hall_id = s.hall_id
                  WHERE s.status = 'Scheduled' AND s.start_time >= NOW()" . ($branchId !== null ? ' AND h.branch_id = ' . (int) $branchId : '')
            ),
            'today_bookings' => (int) DB::value(
                "SELECT COUNT(*) FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id JOIN hall h ON h.hall_id = s.hall_id
                  WHERE DATE(b.created_at) = CURDATE() AND b.status IN ('Confirmed','Completed','Refunded')" . ($branchId !== null ? ' AND h.branch_id = ' . (int) $branchId : '')
            ),
            'today_revenue' => (float) DB::value(
                "SELECT COALESCE(SUM(p.amount),0) FROM payment p
                   JOIN booking b ON b.booking_id = p.booking_id
                   JOIN showtime s ON s.showtime_id = b.showtime_id
                   JOIN hall h ON h.hall_id = s.hall_id
                  WHERE DATE(p.created_at) = CURDATE() AND p.status IN ('Success','Refunded')" . ($branchId !== null ? ' AND h.branch_id = ' . (int) $branchId : '')
            ),
        ];

        $recent = DB::all(
            "SELECT b.reference, b.status, b.total_amount, b.created_at, s.start_time,
                    m.title, h.name AS hall_name, br.name AS branch_name,
                    u.name AS customer_name,
                    (SELECT COUNT(*) FROM booking_seat bs WHERE bs.booking_id = b.booking_id AND bs.status = 'Sold') AS seats
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
               LEFT JOIN `user` u ON u.user_id = b.customer_id
              WHERE 1 = 1" . $bookingFilter . "
              ORDER BY b.created_at DESC
              LIMIT 12"
        );

        $this->view('admin/dashboard', [
            'title'    => 'Dashboard',
            'stats'    => $stats,
            'recent'   => $recent,
            'branchId' => $branchId,
        ]);
    }

    // ---------------------------------------------------------------- movies

    public function movies(): void
    {
        Auth::requireRole(['Admin']);
        $this->view('admin/movies', [
            'title'  => 'Movies',
            'movies' => DB::all(
                "SELECT m.*, GROUP_CONCAT(g.genre ORDER BY g.genre SEPARATOR ', ') AS genres,
                        (SELECT COUNT(*) FROM showtime s WHERE s.movie_id = m.movie_id AND s.start_time >= NOW()) AS future_shows
                   FROM movie m LEFT JOIN movie_genre g ON g.movie_id = m.movie_id
                  GROUP BY m.movie_id ORDER BY m.title"
            ),
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function movieForm(array $params): void
    {
        Auth::requireRole(['Admin']);
        $movieId = isset($params['id']) ? (int) $params['id'] : 0;
        $movie   = $movieId > 0 ? DB::one('SELECT * FROM movie WHERE movie_id = ?', [$movieId]) : null;
        if ($movieId > 0 && $movie === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Movie not found']);
            return;
        }

        if ($movie !== null) {
            $movie['genres'] = implode(', ', array_column(
                DB::all('SELECT genre FROM movie_genre WHERE movie_id = ? ORDER BY genre', [$movieId]),
                'genre'
            ));
        }

        $this->view('admin/movie_form', [
            'title'  => $movieId > 0 ? 'Edit movie' : 'New movie',
            'movie'  => $movie,
            'errors' => [],
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function saveMovie(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $movieId = isset($params['id']) ? (int) $params['id'] : 0;
        $service = new CatalogService();
        $input   = $_POST;
        $result  = $service->saveMovie($input, $movieId > 0 ? $movieId : null);

        if (!$result['ok']) {
            $movie = $input;
            $movie['movie_id'] = $movieId;
            $this->view('admin/movie_form', [
                'title'  => $movieId > 0 ? 'Edit movie' : 'New movie',
                'movie'  => $movie,
                'errors' => $result['errors'],
            ]);
            return;
        }

        Flash::set('success', 'Movie saved.');
        $this->redirect('admin/movies');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function deleteMovie(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new CatalogService())->deleteMovie((int) ($params['id'] ?? 0));
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/movies');
    }

    // -------------------------------------------------------------- branches

    public function branches(): void
    {
        Auth::requireRole(['Admin']);
        $this->view('admin/branches', [
            'title'    => 'Branches',
            'branches' => DB::all(
                "SELECT b.*,
                        (SELECT COUNT(*) FROM hall h WHERE h.branch_id = b.branch_id) AS halls,
                        (SELECT COUNT(*) FROM showtime s JOIN hall h2 ON h2.hall_id = s.hall_id
                          WHERE h2.branch_id = b.branch_id AND s.start_time >= NOW() AND s.status = 'Scheduled') AS future_shows
                   FROM branch b ORDER BY b.name"
            ),
            'errors' => [],
        ]);
    }

    public function saveBranch(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $branchId = (int) $this->input('branch_id', 0);
        $result   = (new CatalogService())->saveBranch($_POST, $branchId > 0 ? $branchId : null);
        if (!$result['ok']) {
            Flash::set('error', implode(' ', $result['errors']));
            $this->redirect('admin/branches');
        }
        Flash::set('success', 'Branch saved.');
        $this->redirect('admin/branches');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function toggleBranch(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new CatalogService())->toggleBranch((int) ($params['id'] ?? 0));
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/branches');
    }

    // ----------------------------------------------------------------- halls

    public function halls(): void
    {
        Auth::requireRole(['Admin']);
        $this->view('admin/halls', [
            'title'    => 'Halls and seats',
            'halls'    => DB::all(
                "SELECT h.*, b.name AS branch_name, b.city,
                        (SELECT COUNT(*) FROM seat s WHERE s.hall_id = h.hall_id) AS seats,
                        (SELECT COUNT(*) FROM seat s2 WHERE s2.hall_id = h.hall_id AND s2.type = 'VIP') AS vip_seats
                   FROM hall h JOIN branch b ON b.branch_id = h.branch_id
                  ORDER BY b.name, h.name"
            ),
            'branches' => DB::all('SELECT branch_id, name, city FROM branch ORDER BY name'),
            'errors'   => [],
        ]);
    }

    public function saveHall(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $hallId = (int) $this->input('hall_id', 0);
        $result = (new CatalogService())->saveHall($_POST, $hallId > 0 ? $hallId : null);
        if (!$result['ok']) {
            Flash::set('error', implode(' ', $result['errors']));
            $this->redirect('admin/halls');
        }
        Flash::set('success', 'Hall saved with its seat layout.');
        $this->redirect('admin/halls/' . (int) $result['hall_id'] . '/seats');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function seatLayout(array $params): void
    {
        Auth::requireRole(['Admin']);
        $hallId = (int) ($params['id'] ?? 0);
        $hall   = DB::one(
            'SELECT h.*, b.name AS branch_name FROM hall h JOIN branch b ON b.branch_id = h.branch_id WHERE h.hall_id = ?',
            [$hallId]
        );
        if ($hall === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Hall not found']);
            return;
        }

        $seats = DB::all(
            'SELECT * FROM seat WHERE hall_id = ? ORDER BY row_label, seat_number',
            [$hallId]
        );
        $rows = [];
        foreach ($seats as $seat) {
            $rows[(string) $seat['row_label']][] = $seat;
        }

        $this->view('admin/seats', [
            'title' => 'Seat layout - ' . $hall['name'],
            'hall'  => $hall,
            'rows'  => $rows,
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function updateSeatLayout(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $hallId  = (int) ($params['id'] ?? 0);
        $service = new CatalogService();
        $action  = (string) $this->input('action', '');

        if ($action === 'add_row') {
            $seatsPerRow = max(1, min(30, (int) $this->input('seats_per_row', 10)));
            $aisleAfter  = max(0, min($seatsPerRow, (int) $this->input('aisle_after', 5)));
            $vip         = (string) $this->input('vip', '0') === '1';

            $lastRow = DB::value('SELECT MAX(row_label) FROM seat WHERE hall_id = ?', [$hallId]);
            $nextRow = $lastRow === null || $lastRow === '' ? 'A' : chr(ord((string) $lastRow) + 1);

            $created = $service->addRow($hallId, $nextRow, $seatsPerRow, $aisleAfter, $vip);
            Flash::set('success', 'Row ' . $nextRow . ' added with ' . $created . ' seats.');
        } elseif ($action === 'remove_row') {
            $rowLabel = strtoupper((string) $this->input('row_label', ''));
            $result   = $service->removeRow($hallId, $rowLabel);
            Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        }

        $this->redirect('admin/halls/' . $hallId . '/seats');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function toggleSeat(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $seatId = (int) ($params['id'] ?? 0);
        $hallId = (int) DB::value('SELECT hall_id FROM seat WHERE seat_id = ?', [$seatId]);
        $result = (new CatalogService())->toggleSeat($seatId);
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/halls/' . $hallId . '/seats');
    }

    // ------------------------------------------------------------- showtimes

    public function showtimes(): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $branchId = $this->scopeBranch();
        $date     = isset($_GET['date']) && $_GET['date'] !== '' ? (string) $_GET['date'] : null;

        $sql = "SELECT s.*, m.title, m.duration, h.name AS hall_name, br.name AS branch_name, br.branch_id,
                       (SELECT COUNT(*) FROM booking_seat bs WHERE bs.showtime_id = s.showtime_id AND bs.status = 'Sold') AS sold,
                       (SELECT COUNT(*) FROM seat st WHERE st.hall_id = h.hall_id AND st.blocked = 0) AS capacity
                  FROM showtime s
                  JOIN movie m ON m.movie_id = s.movie_id
                  JOIN hall h ON h.hall_id = s.hall_id
                  JOIN branch br ON br.branch_id = h.branch_id
                 WHERE 1 = 1";
        $params = [];
        if ($branchId !== null) {
            $sql .= ' AND br.branch_id = ?';
            $params[] = $branchId;
        }
        if ($date !== null) {
            $sql .= ' AND DATE(s.start_time) = ?';
            $params[] = $date;
        } else {
            $sql .= ' AND s.start_time >= CURDATE() - INTERVAL 1 DAY';
        }
        $sql .= ' ORDER BY s.start_time, br.name, h.name';

        $this->view('admin/showtimes', [
            'title'    => 'Showtimes',
            'showtimes' => DB::all($sql, $params),
            'date'     => $date,
            'branchId' => $branchId,
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function showtimeForm(array $params): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $showtimeId = isset($params['id']) ? (int) $params['id'] : 0;
        $showtime   = $showtimeId > 0 ? DB::one('SELECT * FROM showtime WHERE showtime_id = ?', [$showtimeId]) : null;

        if ($showtimeId > 0 && $showtime === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Showtime not found']);
            return;
        }

        $branchId = $this->scopeBranch();
        $hallSql  = 'SELECT h.hall_id, h.name, b.name AS branch_name FROM hall h JOIN branch b ON b.branch_id = h.branch_id WHERE b.active = 1';
        $hallParams = [];
        if ($branchId !== null) {
            $hallSql .= ' AND b.branch_id = ?';
            $hallParams[] = $branchId;
        }
        $hallSql .= ' ORDER BY b.name, h.name';

        $this->view('admin/showtime_form', [
            'title'    => $showtimeId > 0 ? 'Edit showtime' : 'New showtime',
            'showtime' => $showtime,
            'movies'   => DB::all("SELECT movie_id, title, duration FROM movie ORDER BY title"),
            'halls'    => DB::all($hallSql, $hallParams),
            'errors'   => [],
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function saveShowtime(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $showtimeId = isset($params['id']) ? (int) $params['id'] : 0;
        $service    = new ShowtimeService();
        $result     = $service->save($_POST, $showtimeId > 0 ? $showtimeId : null);

        if (!$result['ok']) {
            $branchId = $this->scopeBranch();
            $hallSql  = 'SELECT h.hall_id, h.name, b.name AS branch_name FROM hall h JOIN branch b ON b.branch_id = h.branch_id WHERE b.active = 1';
            $hallParams = [];
            if ($branchId !== null) {
                $hallSql .= ' AND b.branch_id = ?';
                $hallParams[] = $branchId;
            }
            $hallSql .= ' ORDER BY b.name, h.name';

            $this->view('admin/showtime_form', [
                'title'    => $showtimeId > 0 ? 'Edit showtime' : 'New showtime',
                'showtime' => array_merge($_POST, ['showtime_id' => $showtimeId]),
                'movies'   => DB::all('SELECT movie_id, title, duration FROM movie ORDER BY title'),
                'halls'    => DB::all($hallSql, $hallParams),
                'errors'   => $result['errors'],
            ]);
            return;
        }

        Flash::set('success', 'Showtime saved.');
        $this->redirect('admin/showtimes');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function cancelShowtime(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $result = (new ShowtimeService())->cancel((int) ($params['id'] ?? 0));
        Flash::set('success', 'Showtime cancelled. Bookings cancelled: ' . $result['cancelled_bookings']
            . ', refunded: ' . money($result['refunded_amount']) . '.');
        $this->redirect('admin/showtimes');
    }

    // ----------------------------------------------------------------- staff

    public function staff(): void
    {
        Auth::requireRole(['Admin']);
        $this->view('admin/staff', [
            'title'    => 'Staff accounts',
            'staff'    => DB::all(
                "SELECT u.*, b.name AS branch_name FROM `user` u LEFT JOIN branch b ON b.branch_id = u.branch_id
                  WHERE u.role = 'Employee' ORDER BY u.name"
            ),
            'branches' => DB::all('SELECT branch_id, name FROM branch ORDER BY name'),
            'errors'   => [],
        ]);
    }

    public function saveStaff(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new AuthService())->createStaff($_POST);
        if (!$result['ok']) {
            Flash::set('error', implode(' ', $result['errors']));
            $this->redirect('admin/staff');
        }
        Flash::set('success', 'Staff account created.');
        $this->redirect('admin/staff');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function toggleStaff(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new CatalogService())->toggleStaff((int) ($params['id'] ?? 0));
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/staff');
    }

    // --------------------------------------------------------------- coupons

    public function coupons(): void
    {
        Auth::requireRole(['Admin']);
        $this->view('admin/coupons', [
            'title'   => 'Coupons',
            'coupons' => DB::all('SELECT * FROM coupon ORDER BY expiry_date DESC'),
        ]);
    }

    public function saveCoupon(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new CatalogService())->saveCoupon($_POST);
        if (!$result['ok']) {
            Flash::set('error', implode(' ', $result['errors']));
            $this->redirect('admin/coupons');
        }
        Flash::set('success', 'Coupon created.');
        $this->redirect('admin/coupons');
    }

    /**
     * @param array<string,string|null> $params
     */
    public function deleteCoupon(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin']);

        $result = (new CatalogService())->deleteCoupon((int) ($params['id'] ?? 0));
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/coupons');
    }

    /**
     * A Cinema Manager only ever sees their own branch.
     */
    private function scopeBranch(): ?int
    {
        if (Auth::isManager()) {
            return Auth::branchId();
        }
        return null;
    }
}
