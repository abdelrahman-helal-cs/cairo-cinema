<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Config;
use App\Core\Csrf;

/**
 * @param mixed $value
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return App::$base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return App::$base . '/assets/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * @param mixed $amount
 */
function money($amount): string
{
    return number_format((float) $amount, 2) . ' EGP';
}

function dt(?string $value, string $format = 'D d M Y, H:i'): string
{
    if ($value === null || $value === '' || $value === '0000-00-00 00:00:00') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts === false ? (string) $value : date($format, $ts);
}

function csrf_field(): string
{
    return Csrf::field();
}

/**
 * @param mixed $default
 * @return mixed
 */
function cfg(string $key, $default = null)
{
    return Config::get($key, $default);
}

/**
 * @param mixed $value
 */
function old(string $key, $value = ''): string
{
    return e($value);
}

function status_badge(string $status): string
{
    $map = [
        'PendingPayment'     => 'warn',
        'PaymentProcessing'  => 'warn',
        'Confirmed'          => 'ok',
        'Completed'          => 'muted',
        'Expired'            => 'muted',
        'Cancelled'          => 'danger',
        'RefundPending'      => 'warn',
        'Refunded'           => 'info',
        'Valid'              => 'ok',
        'Used'               => 'info',
        'Locked'             => 'warn',
        'Sold'               => 'ok',
        'Released'           => 'muted',
        'Scheduled'          => 'ok',
        'Finished'           => 'muted',
        'Success'            => 'ok',
        'Failed'             => 'danger',
        'Pending'            => 'warn',
    ];
    $tone = isset($map[$status]) ? $map[$status] : 'muted';
    return '<span class="badge badge-' . $tone . '">' . e($status) . '</span>';
}

/**
 * Resolve a movie poster path: absolute URLs are kept, site-relative paths are prefixed.
 *
 * @param mixed $path
 */
function media($path): string
{
    $value = trim((string) $path);
    if ($value === '') {
        return asset('img/posters/poster1.svg');
    }
    if (preg_match('#^https?://#i', $value) === 1) {
        return $value;
    }
    if (strpos($value, 'assets/') === 0) {
        return url($value);
    }
    return asset($value);
}
