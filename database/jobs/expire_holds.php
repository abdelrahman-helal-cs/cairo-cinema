<?php
/**
 * Housekeeping job. Run it from the command line, or from Windows Task Scheduler:
 *
 *     C:\xampp\php\php.exe C:\xampp\htdocs\cinema\database\jobs\expire_holds.php
 *
 * It releases expired seat holds, completes finished bookings, marks past showtimes as
 * Finished and expires old tickets. The application also releases expired holds lazily
 * whenever a seat map is opened or a new hold is created, so the site works even if this
 * job is never scheduled.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));
require APP_ROOT . '/app/Core/App.php';

\App\Core\App::boot();

use App\Services\BookingService;
use App\Services\ShowtimeService;
use App\Services\TicketService;

$bookings = new BookingService();
$expired  = $bookings->expireHolds();
$complete = $bookings->completePastBookings();
$finished = (new ShowtimeService())->finishPastShowtimes();
$tickets  = (new TicketService())->expirePastTickets();

printf(
    "[%s] expired holds: %d | completed bookings: %d | finished showtimes: %d | expired tickets: %d\n",
    date('Y-m-d H:i:s'),
    $expired,
    $complete,
    $finished,
    $tickets
);
