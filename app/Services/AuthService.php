<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Config;
use App\Core\DB;

/**
 * Registration, login and the account lockout rule (requirement 1).
 */
final class AuthService
{
    /**
     * @param array<string,string> $input
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function register(array $input): array
    {
        $name     = isset($input['name']) ? trim($input['name']) : '';
        $email    = isset($input['email']) ? strtolower(trim($input['email'])) : '';
        $phone    = isset($input['phone']) ? trim($input['phone']) : '';
        $password = isset($input['password']) ? (string) $input['password'] : '';

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (DB::value('SELECT user_id FROM user WHERE email = ?', [$email]) !== null) {
            $errors['email'] = 'This email is already registered.';
        }
        if ($phone === '') {
            $errors['phone'] = 'Please enter your phone number.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $userId = DB::insert(
            'INSERT INTO user (name, email, phone, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), 'Customer']
        );

        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    }

    /**
     * @return array{ok:bool,message:string,user:array<string,mixed>|null}
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $user  = DB::one('SELECT * FROM user WHERE email = ?', [$email]);

        if ($user === null) {
            return ['ok' => false, 'message' => 'Email or password is incorrect.', 'user' => null];
        }

        if ($user['active'] !== null && (int) $user['active'] === 0) {
            return ['ok' => false, 'message' => 'This account has been disabled. Contact the administrator.', 'user' => null];
        }

        $lockedUntil = $user['locked_until'] !== null ? strtotime((string) $user['locked_until']) : false;
        if ($lockedUntil !== false && $lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            return [
                'ok'      => false,
                'message' => 'Account locked after too many failed attempts. Try again in ' . $minutes . ' minute(s).',
                'user'    => null,
            ];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $max      = (int) Config::get('auth.max_failed_attempts', 5);
            $lockMins = (int) Config::get('auth.lock_minutes', 15);
            $attempts = (int) $user['failed_attempts'] + 1;
            $lock     = null;
            $message  = 'Email or password is incorrect.';

            if ($attempts >= $max) {
                $lock     = date('Y-m-d H:i:s', time() + $lockMins * 60);
                $attempts = 0;
                $message  = 'Too many failed attempts. The account is locked for ' . $lockMins . ' minutes.';
            }
            DB::run('UPDATE user SET failed_attempts = ?, locked_until = ? WHERE user_id = ?', [$attempts, $lock, $user['user_id']]);

            return ['ok' => false, 'message' => $message, 'user' => null];
        }

        DB::run('UPDATE user SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?', [$user['user_id']]);
        Auth::login($user);

        return ['ok' => true, 'message' => 'Signed in.', 'user' => $user];
    }

    /**
     * Staff accounts are created only by the administrator (requirement 1).
     *
     * @param array<string,string|null> $input
     * @return array{ok:bool,errors:array<string,string>}
     */
    public function createStaff(array $input): array
    {
        $name     = trim((string) ($input['name'] ?? ''));
        $email    = strtolower(trim((string) ($input['email'] ?? '')));
        $phone    = trim((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $staffRole = (string) ($input['staff_role'] ?? 'Counter');
        $branchId  = (int) ($input['branch_id'] ?? 0);

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required.';
        } elseif (DB::value('SELECT user_id FROM user WHERE email = ?', [$email]) !== null) {
            $errors['email'] = 'This email already exists.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }
        if (!in_array($staffRole, ['Counter', 'Inspector', 'Manager'], true)) {
            $errors['staff_role'] = 'Choose a valid staff role.';
        }
        if ($branchId <= 0) {
            $errors['branch_id'] = 'Assign the staff member to a branch.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        DB::insert(
            'INSERT INTO user (name, email, phone, password_hash, role, staff_role, branch_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), 'Employee', $staffRole, $branchId]
        );

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(int $userId): ?array
    {
        return DB::one('SELECT * FROM user WHERE user_id = ?', [$userId]);
    }
}
