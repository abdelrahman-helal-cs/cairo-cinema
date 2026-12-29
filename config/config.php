<?php
/**
 * Application configuration.
 * On XAMPP the defaults below (root / empty password on 3306) are usually correct.
 */
return [
    'app' => [
        'name'     => 'Cairo Cinema - Ticket Booking',
        'timezone' => 'Africa/Cairo',
        'debug'    => true,          // set false for production
        'secret'   => 'change-this-secret-before-going-live',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => getenv('CINEMA_DB_NAME') ?: 'cinema',   // tests use CINEMA_DB_NAME=cinema_test
        'user' => 'root',
        'pass' => '',
    ],

    'booking' => [
        'hold_minutes'                 => 10,   // temporary seat reservation (requirement 8)
        'cleaning_minutes'             => 20,   // gap enforced between showtimes in one hall
        'max_seats_per_booking'        => 10,   // requirement 7: 1 to 10 seats
        'vip_multiplier'               => 1.5,  // VIP seat price = base price * multiplier
        'entry_window_minutes_before'  => 30,   // QR accepted from 30 minutes before start
        'entry_window_minutes_after'   => 15,   // ... until 15 minutes after the show ends
    ],

    'auth' => [
        'max_failed_attempts' => 5,    // requirement 1
        'lock_minutes'        => 15,
    ],

    'mail' => [
        'driver' => 'log',             // 'log' writes tickets to storage/mail/tickets.log
        'from'   => 'no-reply@cinema.local',
    ],

    // Sandbox payment gateway (see README: swap for a real gateway in production)
    'gateway' => [
        'mode'            => 'mock',
        'callback_secret' => 'sandbox-gateway-secret',
        'name'            => 'SandboxPay',
    ],
];
