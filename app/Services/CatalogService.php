<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Administrator catalogue work: movies, branches, halls, seats, staff, coupons
 * (requirements 4, 5, 15).
 */
final class CatalogService
{
    /**
     * @param array<string,mixed> $input
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function saveMovie(array $input, ?int $movieId = null): array
    {
        $title    = trim((string) ($input['title'] ?? ''));
        $desc     = trim((string) ($input['description'] ?? ''));
        $duration = (int) ($input['duration'] ?? 0);
        $language = trim((string) ($input['language'] ?? ''));
        $age      = trim((string) ($input['age_rating'] ?? ''));
        $poster   = trim((string) ($input['poster_url'] ?? ''));
        $trailer  = trim((string) ($input['trailer_url'] ?? ''));
        $status   = (string) ($input['status'] ?? 'NowShowing');
        $genres   = array_values(array_filter(array_map('trim', explode(',', (string) ($input['genres'] ?? '')))));
        $release  = trim((string) ($input['release_date'] ?? ''));

        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        }
        if ($desc === '') {
            $errors['description'] = 'Description is required.';
        }
        if ($duration <= 0) {
            $errors['duration'] = 'Duration must be a positive number of minutes.';
        }
        if ($language === '') {
            $errors['language'] = 'Language is required.';
        }
        if ($age === '') {
            $errors['age_rating'] = 'Age rating is required.';
        }
        if (!in_array($status, ['NowShowing', 'ComingSoon'], true)) {
            $errors['status'] = 'Choose Now Showing or Coming Soon.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $releaseDate = $release !== '' ? date('Y-m-d', (int) strtotime($release)) : null;
        $posterUrl   = $poster !== '' ? $poster : 'assets/img/posters/poster1.svg';
        $trailerUrl  = $trailer !== '' ? $trailer : null;

        if ($movieId !== null) {
            DB::run(
                'UPDATE movie SET title=?, description=?, duration=?, language=?, age_rating=?, poster_url=?, trailer_url=?, release_date=?, status=? WHERE movie_id=?',
                [$title, $desc, $duration, $language, $age, $posterUrl, $trailerUrl, $releaseDate, $status, $movieId]
            );
            DB::run('DELETE FROM movie_genre WHERE movie_id = ?', [$movieId]);
        } else {
            $movieId = DB::insert(
                'INSERT INTO movie (title, description, duration, language, age_rating, poster_url, trailer_url, release_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$title, $desc, $duration, $language, $age, $posterUrl, $trailerUrl, $releaseDate, $status]
            );
        }

        foreach (array_unique($genres) as $genre) {
            if ($genre !== '') {
                DB::insert('INSERT IGNORE INTO movie_genre (movie_id, genre) VALUES (?, ?)', [$movieId, $genre]);
            }
        }

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function deleteMovie(int $movieId): array
    {
        $shows = (int) DB::value('SELECT COUNT(*) FROM showtime WHERE movie_id = ?', [$movieId]);
        if ($shows > 0) {
            return ['ok' => false, 'message' => 'This movie has showtimes. Cancel or delete them first.'];
        }
        DB::run('DELETE FROM movie WHERE movie_id = ?', [$movieId]);
        return ['ok' => true, 'message' => 'Movie deleted.'];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function saveBranch(array $input, ?int $branchId = null): array
    {
        $name    = trim((string) ($input['name'] ?? ''));
        $city    = trim((string) ($input['city'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $phone   = trim((string) ($input['phone'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Branch name is required.';
        }
        if ($city === '') {
            $errors['city'] = 'City is required.';
        }
        if ($address === '') {
            $errors['address'] = 'Address is required.';
        }
        if ($phone === '') {
            $errors['phone'] = 'Phone is required.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        if ($branchId !== null) {
            DB::run('UPDATE branch SET name=?, city=?, address=?, phone=? WHERE branch_id=?', [$name, $city, $address, $phone, $branchId]);
        } else {
            DB::insert(
                'INSERT INTO branch (cinema_id, name, city, address, phone, active) VALUES ((SELECT MIN(cinema_id) FROM cinema), ?, ?, ?, ?, 1)',
                [$name, $city, $address, $phone]
            );
        }
        return ['ok' => true, 'errors' => []];
    }

    /**
     * Deactivating a branch is refused while it still has future confirmed bookings.
     *
     * @return array{ok:bool,message:string}
     */
    public function toggleBranch(int $branchId): array
    {
        $branch = DB::one('SELECT * FROM branch WHERE branch_id = ?', [$branchId]);
        if ($branch === null) {
            return ['ok' => false, 'message' => 'Branch not found.'];
        }

        if ((int) $branch['active'] === 1) {
            $future = (int) DB::value(
                "SELECT COUNT(*) FROM booking b
                   JOIN showtime s ON s.showtime_id = b.showtime_id
                   JOIN hall h ON h.hall_id = s.hall_id
                  WHERE h.branch_id = ? AND b.status IN ('Confirmed','PendingPayment')
                    AND s.start_time >= NOW()",
                [$branchId]
            );
            if ($future > 0) {
                return ['ok' => false, 'message' => 'This branch has ' . $future . ' future confirmed booking(s). Cancel its showtimes before deactivating it.'];
            }
            DB::run('UPDATE branch SET active = 0 WHERE branch_id = ?', [$branchId]);
            return ['ok' => true, 'message' => 'Branch deactivated.'];
        }

        DB::run('UPDATE branch SET active = 1 WHERE branch_id = ?', [$branchId]);
        return ['ok' => true, 'message' => 'Branch activated.'];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{ok:bool,errors:array<string,string>,hall_id?:int}
     */
    public function saveHall(array $input, ?int $hallId = null): array
    {
        $branchId = (int) ($input['branch_id'] ?? 0);
        $name     = trim((string) ($input['name'] ?? ''));
        $errors   = [];

        if (DB::one('SELECT branch_id FROM branch WHERE branch_id = ?', [$branchId]) === null) {
            $errors['branch_id'] = 'Choose a branch.';
        }
        if ($name === '') {
            $errors['name'] = 'Hall name is required.';
        }
        $duplicate = DB::value('SELECT hall_id FROM hall WHERE branch_id = ? AND name = ?', [$branchId, $name]);
        if ($duplicate !== null && (int) $duplicate !== $hallId) {
            $errors['name'] = 'This branch already has a hall with that name.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        if ($hallId !== null) {
            DB::run('UPDATE hall SET branch_id = ?, name = ? WHERE hall_id = ?', [$branchId, $name, $hallId]);
            return ['ok' => true, 'errors' => [], 'hall_id' => $hallId];
        }

        $hallId = DB::insert('INSERT INTO hall (branch_id, name) VALUES (?, ?)', [$branchId, $name]);

        // Default layout: 5 rows x 10 seats, aisle after seat 5, rows A and B VIP.
        for ($i = 0; $i < 5; $i++) {
            $this->addRow($hallId, chr(65 + $i), 10, 5, $i < 2);
        }

        return ['ok' => true, 'errors' => [], 'hall_id' => $hallId];
    }

    public function addRow(int $hallId, string $rowLabel, int $seatsPerRow, int $aisleAfter, bool $vip): int
    {
        $created = 0;
        for ($n = 1; $n <= $seatsPerRow; $n++) {
            DB::insert(
                'INSERT IGNORE INTO seat (hall_id, row_label, seat_number, type, aisle_after, blocked) VALUES (?, ?, ?, ?, ?, 0)',
                [$hallId, $rowLabel, $n, $vip ? 'VIP' : 'Standard', $n === $aisleAfter ? 1 : 0]
            );
            $created++;
        }
        return $created;
    }

    /**
     * Removing a row is refused when one of its seats is booked for a future show.
     *
     * @return array{ok:bool,message:string}
     */
    public function removeRow(int $hallId, string $rowLabel): array
    {
        $booked = (int) DB::value(
            "SELECT COUNT(*) FROM booking_seat bs
               JOIN seat st ON st.seat_id = bs.seat_id
               JOIN showtime s ON s.showtime_id = bs.showtime_id
              WHERE st.hall_id = ? AND st.row_label = ? AND bs.status IN ('Locked','Sold')
                AND s.start_time >= NOW()",
            [$hallId, $rowLabel]
        );
        if ($booked > 0) {
            return ['ok' => false, 'message' => 'Row ' . $rowLabel . ' has ' . $booked . ' seat(s) booked for future shows and cannot be removed.'];
        }
        DB::run('DELETE FROM seat WHERE hall_id = ? AND row_label = ?', [$hallId, $rowLabel]);
        return ['ok' => true, 'message' => 'Row ' . $rowLabel . ' removed.'];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function toggleSeat(int $seatId): array
    {
        $seat = DB::one('SELECT * FROM seat WHERE seat_id = ?', [$seatId]);
        if ($seat === null) {
            return ['ok' => false, 'message' => 'Seat not found.'];
        }
        if ((int) $seat['blocked'] === 0) {
            $booked = (int) DB::value(
                "SELECT COUNT(*) FROM booking_seat bs JOIN showtime s ON s.showtime_id = bs.showtime_id
                  WHERE bs.seat_id = ? AND bs.status IN ('Locked','Sold') AND s.start_time >= NOW()",
                [$seatId]
            );
            if ($booked > 0) {
                return ['ok' => false, 'message' => 'This seat is booked for a future show and cannot be blocked.'];
            }
        }
        DB::run('UPDATE seat SET blocked = 1 - blocked WHERE seat_id = ?', [$seatId]);
        return ['ok' => true, 'message' => (int) $seat['blocked'] === 0 ? 'Seat blocked.' : 'Seat unblocked.'];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function toggleStaff(int $userId): array
    {
        $user = DB::one('SELECT * FROM `user` WHERE user_id = ?', [$userId]);
        if ($user === null || $user['role'] !== 'Employee') {
            return ['ok' => false, 'message' => 'Staff member not found.'];
        }
        DB::run('UPDATE `user` SET active = 1 - active WHERE user_id = ?', [$userId]);
        return ['ok' => true, 'message' => 'Staff account updated.'];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function saveCoupon(array $input): array
    {
        $code    = strtoupper(trim((string) ($input['code'] ?? '')));
        $percent = (int) ($input['discount_percent'] ?? 0);
        $expiry  = trim((string) ($input['expiry_date'] ?? ''));
        $limit   = (int) ($input['usage_limit'] ?? 0);

        $errors = [];
        if ($code === '') {
            $errors['code'] = 'Coupon code is required.';
        } elseif (DB::value('SELECT coupon_id FROM coupon WHERE code = ?', [$code]) !== null) {
            $errors['code'] = 'This coupon code already exists.';
        }
        if ($percent <= 0 || $percent > 100) {
            $errors['discount_percent'] = 'Discount must be between 1 and 100.';
        }
        if ($expiry === '' || strtotime($expiry) === false) {
            $errors['expiry_date'] = 'Enter a valid expiry date.';
        }
        if ($limit <= 0) {
            $errors['usage_limit'] = 'Usage limit must be greater than zero.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        DB::insert(
            'INSERT INTO coupon (code, discount_percent, expiry_date, usage_limit, used_count) VALUES (?, ?, ?, ?, 0)',
            [$code, $percent, date('Y-m-d', (int) strtotime($expiry)), $limit]
        );
        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function deleteCoupon(int $couponId): array
    {
        $used = (int) DB::value('SELECT COUNT(*) FROM booking WHERE coupon_id = ?', [$couponId]);
        if ($used > 0) {
            return ['ok' => false, 'message' => 'This coupon was already used by ' . $used . ' booking(s) and cannot be deleted.'];
        }
        DB::run('DELETE FROM coupon WHERE coupon_id = ?', [$couponId]);
        return ['ok' => true, 'message' => 'Coupon deleted.'];
    }
}
