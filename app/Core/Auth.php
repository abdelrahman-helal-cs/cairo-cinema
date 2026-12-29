<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session identity and role guards.
 * Roles: Customer, Employee (staff_role: Counter|Inspector|Manager), Admin.
 */
final class Auth
{
    /**
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u === null ? null : (int) $u['user_id'];
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u === null ? null : (string) $u['role'];
    }

    public static function staffRole(): ?string
    {
        $u = self::user();
        return ($u === null || empty($u['staff_role'])) ? null : (string) $u['staff_role'];
    }

    public static function branchId(): ?int
    {
        $u = self::user();
        return ($u === null || empty($u['branch_id'])) ? null : (int) $u['branch_id'];
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'Admin';
    }

    public static function isManager(): bool
    {
        return self::role() === 'Employee' && self::staffRole() === 'Manager';
    }

    public static function isCounter(): bool
    {
        return self::role() === 'Employee' && self::staffRole() === 'Counter';
    }

    public static function isInspector(): bool
    {
        return self::role() === 'Employee' && self::staffRole() === 'Inspector';
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user'] = [
            'user_id'    => (int) $user['user_id'],
            'name'       => (string) $user['name'],
            'email'      => (string) $user['email'],
            'role'       => (string) $user['role'],
            'staff_role' => isset($user['staff_role']) ? $user['staff_role'] : null,
            'branch_id'  => isset($user['branch_id']) ? $user['branch_id'] : null,
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('error', 'Please sign in to continue.');
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
            redirect('login');
        }
    }

    /**
     * @param array<int,string> $roles
     */
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!in_array((string) self::role(), $roles, true)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied']);
            exit;
        }
    }

    public static function homePath(): string
    {
        if (self::isAdmin() || self::isManager()) {
            return 'admin';
        }
        if (self::isCounter()) {
            return 'staff/counter';
        }
        if (self::isInspector()) {
            return 'staff/scan';
        }
        return 'movies';
    }
}
