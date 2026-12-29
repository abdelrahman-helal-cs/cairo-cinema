<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\View;
use App\Services\BookingService;
use App\Services\SeatLockService;

final class BookingController extends Controller
{
    /**
     * @param array<string,string|null> $params
     */
    public function seats(array $params): void
    {
        Auth::requireLogin();
        $showtimeId = (int) ($params['id'] ?? 0);
        $seatLock   = new SeatLockService();
        $map        = $seatLock->seatMap($showtimeId);

        if ($map === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Showtime not found']);
            return;
        }

        $counterMode = isset($_GET['mode']) && $_GET['mode'] === 'counter' && in_array(Auth::role(), ['Admin', 'Employee'], true);

        // "Suggest N adjacent seats" asks the SeatLockService for a free block in one row.
        $preselected = [];
        if (isset($_GET['suggest'])) {
            $wanted = max(2, min((int) cfg('booking.max_seats_per_booking', 10), (int) $_GET['suggest']));
            $preselected = $seatLock->suggestAdjacent($map, $wanted);
        }

        $this->view('seats', [
            'title'       => 'Choose seats',
            'map'         => $map,
            'counterMode' => $counterMode,
            'vipMultiplier' => (float) cfg('booking.vip_multiplier', 1.5),
            'holdMinutes' => (int) cfg('booking.hold_minutes', 10),
            'preselected' => $preselected,
        ]);
    }

    public function hold(): void
    {
        $this->requirePost();
        Auth::requireLogin();

        $showtimeId = (int) $this->input('showtime_id', 0);
        $seatIds    = isset($_POST['seats']) && is_array($_POST['seats']) ? $_POST['seats'] : [];
        $counterMode = (string) $this->input('mode', '') === 'counter' && in_array(Auth::role(), ['Admin', 'Employee'], true);

        $customerId = Auth::role() === 'Customer' ? Auth::id() : null;
        $employeeId = in_array(Auth::role(), ['Admin', 'Employee'], true) ? Auth::id() : null;

        if (Auth::role() === 'Customer') {
            $employeeId = null;
        }

        $service = new BookingService();
        $result  = $service->create($showtimeId, $seatIds, $customerId, $employeeId);

        if (!$result['ok']) {
            Flash::set('error', $result['message']);
            $this->redirect('book/' . $showtimeId . ($counterMode ? '?mode=counter' : ''));
        }

        $this->redirect('checkout/' . $result['reference']);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function checkout(array $params): void
    {
        Auth::requireLogin();
        $service = new BookingService();
        $booking = $service->findByReference((string) ($params['reference'] ?? ''));

        if ($booking === null || !$this->canView($booking)) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Booking not found']);
            return;
        }

        if ($booking['status'] !== 'PendingPayment') {
            $this->redirect('booking/' . $booking['reference']);
        }

        $seats = $service->seats((int) $booking['booking_id']);
        $remaining = 0;
        if ($booking['hold_expires_at'] !== null) {
            $remaining = max(0, strtotime((string) $booking['hold_expires_at']) - time());
        }

        $this->view('checkout', [
            'title'     => 'Review and pay',
            'booking'   => $booking,
            'seats'     => $seats,
            'remaining' => $remaining,
            'counterMode' => $booking['employee_id'] !== null && $booking['customer_id'] === null,
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function applyCoupon(array $params): void
    {
        $this->requirePost();
        Auth::requireLogin();

        $service = new BookingService();
        $booking = $service->findByReference((string) ($params['reference'] ?? ''));
        if ($booking === null || !$this->canView($booking)) {
            $this->redirect('movies');
        }

        $result = $service->applyCoupon((int) $booking['booking_id'], (string) $this->input('code', ''));
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('checkout/' . $booking['reference']);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function show(array $params): void
    {
        Auth::requireLogin();
        $service = new BookingService();
        $booking = $service->findByReference((string) ($params['reference'] ?? ''));

        if ($booking === null || !$this->canView($booking)) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Booking not found']);
            return;
        }

        $seats  = $service->seats((int) $booking['booking_id']);
        $quote  = $service->quoteCancel($booking);
        $tickets = [];
        foreach ($seats as $seat) {
            if (!empty($seat['qr_token'])) {
                $tickets[] = $seat;
            }
        }

        $this->view('booking', [
            'title'   => 'Booking ' . $booking['reference'],
            'booking' => $booking,
            'seats'   => $seats,
            'quote'   => $quote,
            'payments' => $service->payments((int) $booking['booking_id']),
        ]);
    }

    public function index(): void
    {
        Auth::requireLogin();
        if (Auth::role() !== 'Customer') {
            $this->redirect(Auth::homePath());
        }

        $service = new BookingService();
        $history = $service->history((int) Auth::id());

        $this->view('bookings', [
            'title'    => 'My bookings',
            'upcoming' => $history['upcoming'],
            'past'     => $history['past'],
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function cancel(array $params): void
    {
        $this->requirePost();
        Auth::requireLogin();

        $service = new BookingService();
        $booking = $service->findByReference((string) ($params['reference'] ?? ''));
        if ($booking === null || !$this->canView($booking)) {
            $this->redirect('movies');
        }

        $result = $service->cancel((int) $booking['booking_id'], Auth::id(), 'Cancelled by customer');
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('booking/' . $booking['reference']);
    }

    /**
     * @param array<string,mixed> $booking
     */
    private function canView(array $booking): bool
    {
        if (in_array(Auth::role(), ['Admin', 'Employee'], true)) {
            return true;
        }
        return $booking['customer_id'] !== null && (int) $booking['customer_id'] === (int) Auth::id();
    }
}
