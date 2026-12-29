<?php
/**
 * Integration tests for the domain rules. They run against a separate database so the demo
 * data is never touched:
 *
 *   mysql -u root -e "CREATE DATABASE cinema_test CHARACTER SET utf8mb4"
 *   mysql -u root cinema_test < database/schema.sql      (remove the CREATE DATABASE / USE lines)
 *   mysql -u root cinema_test < database/seed.sql
 *   set CINEMA_DB_NAME=cinema_test
 *   php tests/run_tests.php
 *
 * The file tests/README.txt has the exact commands.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/Core/App.php';

putenv('CINEMA_DB_NAME=cinema_test');
\App\Core\App::boot();

use App\Core\Config;
use App\Core\DB;
use App\Services\AuthService;
use App\Services\BookingService;
use App\Services\CatalogService;
use App\Services\MovieService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\SeatLockService;
use App\Services\ShowtimeService;
use App\Services\TicketService;
use App\Support\QrCode;

$dbName = (string) Config::get('db.name');
if ($dbName !== 'cinema_test') {
    fwrite(STDERR, "Refusing to run: tests need the database cinema_test, got '{$dbName}'.\n");
    exit(2);
}

$pass = 0;
$fail = 0;
$failures = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail, $failures;
    if ($ok) {
        $pass++;
        echo "  ok    {$name}\n";
        return;
    }
    $fail++;
    $failures[] = $name . ($detail !== '' ? ' -> ' . $detail : '');
    echo "  FAIL  {$name}" . ($detail !== '' ? ' -> ' . $detail : '') . "\n";
}

function section(string $title): void
{
    echo "\n== {$title}\n";
}

// ---------------------------------------------------------------- fixtures
$catalog = new CatalogService();
$branchId = (int) DB::value('SELECT MIN(branch_id) FROM branch');
$hallResult = $catalog->saveHall(['branch_id' => $branchId, 'name' => 'Test Hall ' . date('His')]);
$hallId = (int) ($hallResult['hall_id'] ?? 0);

$movieId = (int) DB::value('SELECT MIN(movie_id) FROM movie');
$duration = (int) DB::value('SELECT duration FROM movie WHERE movie_id = ?', [$movieId]);

$showtimes = new ShowtimeService();
$mk = function (string $offset) use ($showtimes, $movieId, $hallId): int {
    $start = date('Y-m-d H:i:s', strtotime($offset));
    $res = $showtimes->save(['movie_id' => $movieId, 'hall_id' => $hallId, 'start_time' => $start, 'base_price' => 100]);
    return (int) ($res['showtime_id'] ?? 0);
};

$stFar  = $mk('+72 hours');
$stScan = $mk('+48 hours');
$stMid  = $mk('+6 hours');
$stSoon = $mk('+1 hour');

$seats = array_map('intval', array_column(
    DB::all("SELECT seat_id FROM seat WHERE hall_id = ? ORDER BY row_label, seat_number LIMIT 20", [$hallId]),
    'seat_id'
));

$customerEmail = 'test' . date('His') . '@example.com';
$auth = new AuthService();
$auth->register(['name' => 'Test Customer', 'email' => $customerEmail, 'phone' => '01099999999', 'password' => 'Secret123']);
$customerId = (int) DB::value('SELECT user_id FROM `user` WHERE email = ?', [$customerEmail]);

$bookingService = new BookingService();
$seatLock = new SeatLockService();
$payments = new PaymentService();
$tickets = new TicketService();

// ---------------------------------------------------------------- 1. auth
section('Registration and login lockout (requirement 1)');

$dup = $auth->register(['name' => 'Copy', 'email' => $customerEmail, 'phone' => '01099999998', 'password' => 'Secret123']);
check('duplicate email is refused', $dup['ok'] === false && isset($dup['errors']['email']));

$bad = $auth->login($customerEmail, 'wrong-password');
check('wrong password is rejected', $bad['ok'] === false);

for ($i = 0; $i < 4; $i++) {
    $bad = $auth->login($customerEmail, 'wrong-password');
}
check('fifth failure locks the account', $bad['ok'] === false && strpos($bad['message'], 'locked') !== false, $bad['message']);

$locked = $auth->login($customerEmail, 'Secret123');
check('correct password is refused while locked', $locked['ok'] === false && strpos($locked['message'], 'locked') !== false, $locked['message']);

DB::run('UPDATE `user` SET locked_until = NULL, failed_attempts = 0 WHERE user_id = ?', [$customerId]);
$good = $auth->login($customerEmail, 'Secret123');
check('login works after the lock expires', $good['ok'] === true);

$staff = $auth->createStaff([
    'name' => 'Test Counter', 'email' => 'counter' . date('His') . '@example.com', 'phone' => '01088888888',
    'password' => 'Counter123', 'staff_role' => 'Counter', 'branch_id' => $branchId,
]);
check('administrator can create a staff account', $staff['ok'] === true);

// ---------------------------------------------------------------- 2. seat map and holds
section('Seat map, prices and temporary holds (requirements 7 and 8)');

$map = $seatLock->seatMap($stFar);
check('seat map loads with rows', $map !== null && count($map['rows']) > 0);
$vipSeat = null;
$standardSeat = null;
foreach ($map['rows'] as $rowSeats) {
    foreach ($rowSeats as $seat) {
        if ($seat['type'] === 'VIP' && $vipSeat === null) { $vipSeat = $seat; }
        if ($seat['type'] === 'Standard' && $standardSeat === null) { $standardSeat = $seat; }
    }
}
check('VIP seat is priced above the base price', $vipSeat !== null && $vipSeat['price'] > (float) $map['base_price']);

$hold = $bookingService->create($stFar, [$seats[0], $seats[1]], $customerId);
check('hold of two seats succeeds', $hold['ok'] === true, $hold['message']);
$firstBookingId = (int) $hold['booking_id'];

$conflict = $bookingService->create($stFar, [$seats[0]], (int) DB::value('SELECT MIN(user_id) FROM `user` WHERE role = ?', ['Customer']));
check('second customer cannot hold a held seat', $conflict['ok'] === false, $conflict['message']);

$tooMany = $bookingService->create($stFar, array_slice($seats, 0, 11), $customerId);
check('more than 10 seats is refused', $tooMany['ok'] === false);

$catalog->toggleSeat($seats[19]);
$blocked = $bookingService->create($stFar, [$seats[19]], $customerId);
check('a blocked seat cannot be sold', $blocked['ok'] === false, $blocked['message']);
$catalog->toggleSeat($seats[19]);

$suggestion = $seatLock->suggestAdjacent($seatLock->seatMap($stFar), 3);
check('adjacent suggestion returns 3 seats in one row', count($suggestion) === 3);
$labels = [];
foreach ($suggestion as $seatId) {
    $row = DB::one('SELECT row_label, seat_number FROM seat WHERE seat_id = ?', [$seatId]);
    $labels[$row['row_label']][] = (int) $row['seat_number'];
}
$contiguous = true;
foreach ($labels as $numbers) {
    sort($numbers);
    for ($i = 1; $i < count($numbers); $i++) {
        if ($numbers[$i] !== $numbers[$i - 1] + 1) { $contiguous = false; }
    }
}
check('suggested seats are neighbouring seats in one row', $contiguous && count($labels) === 1);

// ---------------------------------------------------------------- 3. expiry
section('Unpaid holds expire and release their seats');

DB::run('UPDATE booking SET hold_expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE booking_id = ?', [$firstBookingId]);
$released = $bookingService->expireHolds($stFar);
check('expireHolds released the booking', $released >= 1);
$status = (string) DB::value('SELECT status FROM booking WHERE booking_id = ?', [$firstBookingId]);
check('booking status is Expired', $status === 'Expired', $status);
$mapAfter = $seatLock->seatMap($stFar);
$state = null;
foreach ($mapAfter['rows'] as $rowSeats) {
    foreach ($rowSeats as $seat) {
        if ((int) $seat['seat_id'] === $seats[0]) { $state = $seat['state']; }
    }
}
check('seat is Available again', $state === 'Available', (string) $state);

// ---------------------------------------------------------------- 4. payment + tickets
section('Payment confirms the booking and issues one QR ticket per seat');

$hold2 = $bookingService->create($stScan, [$seats[2], $seats[3]], $customerId);
$booking2 = (int) $hold2['booking_id'];
$start = $payments->start($booking2);
check('payment session created', $start['ok'] === true && $start['payment'] !== null);
$gatewayRef = (string) $start['payment']['gateway_ref'];

$result = $payments->handleResult($gatewayRef, true, 'evt-' . $gatewayRef);
check('successful gateway result confirms the booking', $result['outcome'] === 'confirmed', $result['outcome']);
check('booking status is Confirmed', (string) DB::value('SELECT status FROM booking WHERE booking_id = ?', [$booking2]) === 'Confirmed');
check('seats became Sold', (int) DB::value("SELECT COUNT(*) FROM booking_seat WHERE booking_id = ? AND status = 'Sold'", [$booking2]) === 2);
$ticketRows = $tickets->forBooking($booking2);
check('one ticket per seat was issued', count($ticketRows) === 2);

$repeat = $payments->handleResult($gatewayRef, true, 'evt-' . $gatewayRef);
check('repeated callback is processed once', $repeat['outcome'] === 'duplicate', $repeat['outcome']);

// ---------------------------------------------------------------- 5. QR verification
section('QR ticket verification (requirement 12)');

$token = (string) $ticketRows[0]['qr_token'];
$wrongBranch = $tickets->verify($token, 999);
check('ticket from another branch is rejected', $wrongBranch['ok'] === false && strpos($wrongBranch['reason'], 'branch') !== false, $wrongBranch['reason']);

$branchOfHall = (int) DB::value('SELECT b.branch_id FROM hall h JOIN branch b ON b.branch_id = h.branch_id WHERE h.hall_id = ?', [$hallId]);
DB::run("UPDATE showtime SET start_time = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE showtime_id = ?", [$stScan]);
$okScan = $tickets->verify($token, $branchOfHall);
check('valid ticket is accepted inside the entry window', $okScan['ok'] === true, $okScan['reason']);
$secondScan = $tickets->verify($token, $branchOfHall);
check('second scan of the same ticket is rejected', $secondScan['ok'] === false && strpos($secondScan['reason'], 'already used') !== false, $secondScan['reason']);
check('ticket status is Used', (string) DB::value('SELECT status FROM ticket WHERE qr_token = ?', [$token]) === 'Used');

$early = $tickets->verify((string) $ticketRows[1]['qr_token'], $branchOfHall);
check('unknown/early ticket handling returns a reason', $early['reason'] !== '');

// ---------------------------------------------------------------- 6. payment after expiry
section('Payment that arrives after the hold expired is refunded (requirement 10)');

$hold3 = $bookingService->create($stFar, [$seats[4]], $customerId);
$booking3 = (int) $hold3['booking_id'];
$pay3 = $payments->start($booking3);
DB::run('UPDATE booking SET hold_expires_at = DATE_SUB(NOW(), INTERVAL 2 MINUTE) WHERE booking_id = ?', [$booking3]);
$late = $payments->handleResult((string) $pay3['payment']['gateway_ref'], true, 'evt-late-' . $booking3);
check('late payment is refunded, not confirmed', $late['outcome'] === 'refunded', $late['outcome']);
check('payment row is Refunded', (string) DB::value('SELECT status FROM payment WHERE booking_id = ?', [$booking3]) === 'Refunded');
check('no ticket exists for the late payment', count($tickets->forBooking($booking3)) === 0);

// ---------------------------------------------------------------- 7. cancellation policy
section('Cancellation and refund policy (requirement 13)');

$hold4 = $bookingService->create($stFar, [$seats[5]], $customerId);
$booking4 = (int) $hold4['booking_id'];
$pay4 = $payments->start($booking4);
$payments->handleResult((string) $pay4['payment']['gateway_ref'], true, 'evt-c4-' . $booking4);
$booking4Row = DB::one('SELECT b.*, s.start_time FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id WHERE b.booking_id = ?', [$booking4]);
$quote4 = $bookingService->quoteCancel($booking4Row);
check('more than 24 hours before the show: 100%', $quote4['allowed'] === true && $quote4['percent'] === 100, $quote4['reason']);
$cancel4 = $bookingService->cancel($booking4, $customerId, 'test');
check('cancellation refunds the full amount', $cancel4['ok'] === true && abs($cancel4['refund'] - (float) $booking4Row['total_amount']) < 0.01, $cancel4['message']);
check('tickets were cancelled', (int) DB::value("SELECT COUNT(*) FROM ticket t JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id WHERE bs.booking_id = ? AND t.status = 'Cancelled'", [$booking4]) === 1);
$releasedSeat = (int) DB::value("SELECT COUNT(*) FROM booking_seat WHERE booking_id = ? AND status = 'Released'", [$booking4]);
check('seats were released', $releasedSeat === 1);

$hold5 = $bookingService->create($stMid, [$seats[6]], $customerId);
$booking5 = (int) $hold5['booking_id'];
$pay5 = $payments->start($booking5);
$payments->handleResult((string) $pay5['payment']['gateway_ref'], true, 'evt-c5-' . $booking5);
$booking5Row = DB::one('SELECT b.*, s.start_time FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id WHERE b.booking_id = ?', [$booking5]);
$quote5 = $bookingService->quoteCancel($booking5Row);
check('between 2 and 24 hours before the show: 50%', $quote5['allowed'] === true && $quote5['percent'] === 50, $quote5['reason']);

$hold6 = $bookingService->create($stSoon, [$seats[7]], $customerId);
$booking6 = (int) $hold6['booking_id'];
$pay6 = $payments->start($booking6);
$payments->handleResult((string) $pay6['payment']['gateway_ref'], true, 'evt-c6-' . $booking6);
$booking6Row = DB::one('SELECT b.*, s.start_time FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id WHERE b.booking_id = ?', [$booking6]);
$quote6 = $bookingService->quoteCancel($booking6Row);
check('under 2 hours before the show: not allowed', $quote6['allowed'] === false, $quote6['reason']);

$usedBooking = $booking2;
$usedRow = DB::one('SELECT b.*, s.start_time FROM booking b JOIN showtime s ON s.showtime_id = b.showtime_id WHERE b.booking_id = ?', [$usedBooking]);
$quoteUsed = $bookingService->quoteCancel($usedRow);
check('a booking with a used ticket cannot be cancelled', $quoteUsed['allowed'] === false, $quoteUsed['reason']);

$cancelShow = $showtimes->cancel($stSoon);
check('cancelling a showtime refunds its paid bookings', $cancelShow['cancelled_bookings'] >= 1);

// ---------------------------------------------------------------- 8. showtime conflicts
section('Showtime overlap with the 20-minute cleaning gap (requirement 6)');

$startFar = date('Y-m-d H:i:s', strtotime('+72 hours'));
$sameTime = $showtimes->save(['movie_id' => $movieId, 'hall_id' => $hallId, 'start_time' => $startFar, 'base_price' => 100]);
check('overlapping showtime in the same hall is refused', $sameTime['ok'] === false);

$gapStart = date('Y-m-d H:i:s', strtotime('+72 hours +' . ($duration + 10) . ' minutes'));
$inGap = $showtimes->save(['movie_id' => $movieId, 'hall_id' => $hallId, 'start_time' => $gapStart, 'base_price' => 100]);
check('a show starting inside the cleaning gap is refused', $inGap['ok'] === false);

$afterGap = date('Y-m-d H:i:s', strtotime('+72 hours +' . ($duration + 25) . ' minutes'));
$fits = $showtimes->save(['movie_id' => $movieId, 'hall_id' => $hallId, 'start_time' => $afterGap, 'base_price' => 100]);
check('a show after the cleaning gap is accepted', $fits['ok'] === true);

// ---------------------------------------------------------------- 9. coupons
section('Coupons (requirement 9)');

$hold7 = $bookingService->create($stMid, [$seats[8], $seats[9]], $customerId);
$booking7 = (int) $hold7['booking_id'];
$before = (float) DB::value('SELECT total_amount FROM booking WHERE booking_id = ?', [$booking7]);
$coupon = $bookingService->applyCoupon($booking7, 'CINEMA10');
$after = (float) DB::value('SELECT total_amount FROM booking WHERE booking_id = ?', [$booking7]);
check('CINEMA10 applies 10% off', $coupon['ok'] === true && abs($after - round($before * 0.9, 2)) < 0.01, $coupon['message']);

DB::run("INSERT INTO coupon (code, discount_percent, expiry_date, usage_limit, used_count) VALUES ('EXPIRED1', 50, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 10, 0)");
$expiredCoupon = $bookingService->applyCoupon($booking7, 'EXPIRED1');
check('an expired coupon is refused', $expiredCoupon['ok'] === false);

// ---------------------------------------------------------------- 10. guards
section('Protective rules for branches, seats and rows (requirements 4 and 5)');

$branchGuard = $catalog->toggleBranch($branchId);
check('branch with future bookings cannot be deactivated', $branchGuard['ok'] === false, $branchGuard['message']);

$rowOfSoldSeat = (string) DB::value('SELECT row_label FROM seat WHERE seat_id = ?', [$seats[2]]);
$rowGuard = $catalog->removeRow($hallId, $rowOfSoldSeat);
check('row with a sold seat cannot be removed', $rowGuard['ok'] === false, $rowGuard['message']);

$seatGuard = $catalog->toggleSeat($seats[2]);
check('a sold seat cannot be blocked', $seatGuard['ok'] === false, $seatGuard['message']);

// ---------------------------------------------------------------- 11. reports
section('Reports (requirement 17)');

$summary = (new ReportService())->summary(['from' => date('Y-m-d', strtotime('-1 day')), 'to' => date('Y-m-d'), 'branch_id' => null, 'movie_id' => null]);
check('summary reports gross revenue', $summary['gross'] > 0, 'gross=' . $summary['gross']);
check('summary counts seats sold', $summary['seats'] > 0);

// ---------------------------------------------------------------- 12. QR encoder
section('QR code encoder');

$matrix = QrCode::matrix('CT-' . str_repeat('a', 30));
check('matrix is square', count($matrix) === count($matrix[0]));
check('matrix size matches a QR version', (count($matrix) - 17) % 4 === 0);
check('finder pattern is present', $matrix[0][0] === true && $matrix[6][6] === true && $matrix[0][6] === true);
$svg = QrCode::svg('CT-test-token');
check('svg output is produced', strpos($svg, '<svg') === 0 && strpos($svg, '<path') !== false);

// ---------------------------------------------------------------- summary
echo "\n" . str_repeat('-', 60) . "\n";
echo "Passed: {$pass}   Failed: {$fail}\n";
if ($failures !== []) {
    echo "\nFailures:\n";
    foreach ($failures as $failure) {
        echo ' - ' . $failure . "\n";
    }
}
exit($fail === 0 ? 0 : 1);
