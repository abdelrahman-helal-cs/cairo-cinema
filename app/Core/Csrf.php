<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function verify(): void
    {
        $sent = isset($_POST['_token']) ? (string) $_POST['_token'] : '';
        if ($sent === '' || !hash_equals(self::token(), $sent)) {
            http_response_code(419);
            Flash::set('error', 'Your session expired. Please try again.');
            redirect('');
        }
    }
}
