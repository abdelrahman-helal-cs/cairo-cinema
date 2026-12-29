<?php
/**
 * Cinema Ticket Booking System - front controller.
 * Every request enters here (see .htaccess) and is dispatched by the router.
 */
declare(strict_types=1);

define('APP_ROOT', __DIR__);

require APP_ROOT . '/app/Core/App.php';

\App\Core\App::run();
