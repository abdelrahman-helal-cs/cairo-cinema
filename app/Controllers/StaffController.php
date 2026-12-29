<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\PaymentService;

final class StaffController extends Controller
{
    public function counter(): void
    {
        Auth::requireRole(['Admin', 'Employee']);

        $branchId = Auth::isAdmin() ? (isset($_GET['branch']) ? (int) $_GET['branch'] : null) : Auth::branchId();
        $query    = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

        $sql = "SELECT s.showtime_id, s.start_time, s.base_price, s.status,
                       m.title, m.duration, m.poster_url,
                       h.name AS hall_name, br.name AS branch_name, br.branch_id,
                       (SELECT COUNT(*) FROM seat st WHERE st.hall_id = h.hall_id AND st.blocked = 0) AS capacity,
                       (SELECT COUNT(*) FROM booking_seat bs WHERE bs.showtime_id = s.showtime_id AND bs.status = 'Sold') AS sold
                  FROM showtime s
                  JOIN movie m ON m.movie_id = s.movie_id
                  JOIN hall h ON h.hall_id = s.hall_id
                  JOIN branch br ON br.branch_id = h.branch_id
                 WHERE s.status = 'Scheduled'
                   AND s.start_time >= NOW() - INTERVAL 2 HOUR
                   AND s.start_time <= NOW() + INTERVAL 1 DAY";
        $params = [];
        if ($branchId !== null) {
            $sql .= ' AND br.branch_id = ?';
            $params[] = $branchId;
        }
        $sql .= ' ORDER BY s.start_time, br.name';

        $searchResults = [];
        if ($query !== '') {
            $searchResults = DB::all(
                "SELECT b.*, m.title, s.start_time, h.name AS hall_name, br.name AS branch_name,
                        u.name AS customer_name, u.phone AS customer_phone
                   FROM booking b
                   JOIN showtime s ON s.showtime_id = b.showtime_id
                   JOIN movie m ON m.movie_id = s.movie_id
                   JOIN hall h ON h.hall_id = s.hall_id
                   JOIN branch br ON br.branch_id = h.branch_id
                   LEFT JOIN `user` u ON u.user_id = b.customer_id
                  WHERE (b.reference LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)
                  ORDER BY b.created_at DESC
                  LIMIT 20",
                ['%' . $query . '%', '%' . $query . '%', '%' . $query . '%']
            );
        }

        $this->view('staff/counter', [
            'title'    => 'Box office',
            'showtimes' => DB::all($sql, $params),
            'query'    => $query,
            'results'  => $searchResults,
            'branches' => DB::all('SELECT branch_id, name FROM branch ORDER BY name'),
            'branchId' => $branchId,
        ]);
    }

    public function sell(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $showtimeId = (int) $this->input('showtime_id', 0);
        $seatIds    = isset($_POST['seats']) && is_array($_POST['seats']) ? $_POST['seats'] : [];
        $phone      = trim((string) $this->input('customer_phone', ''));

        $customerId = null;
        if ($phone !== '') {
            $found = DB::one('SELECT user_id FROM `user` WHERE phone = ? AND role = ?', [$phone, 'Customer']);
            if ($found !== null) {
                $customerId = (int) $found['user_id'];
            }
        }

        $bookingService = new BookingService();
        $hold = $bookingService->create($showtimeId, $seatIds, $customerId, Auth::id());
        if (!$hold['ok']) {
            Flash::set('error', $hold['message']);
            $this->redirect('book/' . $showtimeId . '?mode=counter');
        }

        $paymentService = new PaymentService();
        $payment = $paymentService->cash((int) $hold['booking_id']);
        Flash::set($payment['ok'] ? 'success' : 'error', $payment['message'] . ' Booking ' . $hold['reference'] . '.');
        $this->redirect('booking/' . $hold['reference']);
    }

    /**
     * Take the cash for a booking that was started at the counter.
     *
     * @param array<string,string|null> $params
     */
    public function cash(array $params): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $reference = (string) ($params['reference'] ?? '');
        $booking   = (new BookingService())->findByReference($reference);
        if ($booking === null) {
            Flash::set('error', 'Booking not found.');
            $this->redirect('staff/counter');
        }

        $result = (new PaymentService())->cash((int) $booking['booking_id']);
        Flash::set($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('booking/' . $reference);
    }

    public function resend(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $reference = (string) $this->input('reference', '');
        $booking = (new BookingService())->findByReference($reference);
        if ($booking === null) {
            Flash::set('error', 'Booking not found.');
            $this->redirect('staff/counter');
        }

        (new NotificationService())->sendTickets((int) $booking['booking_id']);
        Flash::set('success', 'Tickets for ' . $reference . ' were sent again (see storage/mail/notifications.log).');
        $this->redirect('booking/' . $reference);
    }
}
