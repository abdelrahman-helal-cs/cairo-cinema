<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Flash;
use App\Core\View;
use App\Services\BookingService;
use App\Services\PaymentService;

final class PaymentController extends Controller
{
    /**
     * @param array<string,string|null> $params
     */
    public function start(array $params): void
    {
        $this->requirePost();
        Auth::requireLogin();

        $bookingService = new BookingService();
        $booking = $bookingService->findByReference((string) ($params['reference'] ?? ''));
        if ($booking === null) {
            $this->redirect('movies');
        }
        if (Auth::role() === 'Customer' && (int) $booking['customer_id'] !== (int) Auth::id()) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied']);
            return;
        }

        $paymentService = new PaymentService();
        $result = $paymentService->start((int) $booking['booking_id']);
        if (!$result['ok'] || $result['payment'] === null) {
            Flash::set('error', $result['message']);
            $this->redirect('booking/' . $booking['reference']);
        }

        $this->redirect('gateway/' . $result['payment']['gateway_ref']);
    }

    /**
     * The sandbox gateway page. In production this screen belongs to the payment provider.
     *
     * @param array<string,string|null> $params
     */
    public function gateway(array $params): void
    {
        Auth::requireLogin();
        $gatewayRef = (string) ($params['gatewayRef'] ?? '');
        $paymentService = new PaymentService();
        $payment = $paymentService->byGatewayRef($gatewayRef);

        if ($payment === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Payment session not found']);
            return;
        }

        $booking = DB::one(
            'SELECT b.*, m.title, s.start_time FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
              WHERE b.booking_id = ?',
            [$payment['booking_id']]
        );

        $this->view('gateway', [
            'title'    => 'Secure payment',
            'payment'  => $payment,
            'booking'  => $booking,
            'signOk'   => $paymentService->sign($gatewayRef, 'success'),
            'signFail' => $paymentService->sign($gatewayRef, 'failure'),
            'gatewayName' => (string) cfg('gateway.name', 'SandboxPay'),
        ]);
    }

    /**
     * Result posted back by the sandbox gateway.
     *
     * @param array<string,string|null> $params
     */
    public function gatewayResult(array $params): void
    {
        $this->requirePost();
        Auth::requireLogin();

        $gatewayRef = (string) ($params['gatewayRef'] ?? '');
        $action     = (string) $this->input('action', 'fail');
        $service    = new PaymentService();

        $success   = $action === 'pay';
        $resultKey = $success ? 'success' : 'failure';
        $signature = (string) $this->input('signature', '');

        if (!$service->verifySignature($gatewayRef, $resultKey, $signature)) {
            Flash::set('error', 'The gateway signature did not match. Payment ignored.');
            $this->redirect('movies');
        }

        $eventId = 'evt_' . $gatewayRef . '_' . ($success ? 'ok' : 'fail') . '_' . substr(hash('sha256', $signature), 0, 8);
        $result  = $service->handleResult($gatewayRef, $success, $eventId);

        $payment = $service->byGatewayRef($gatewayRef);
        $booking = $payment !== null ? (new BookingService())->findByReference(
            (string) DB::value('SELECT reference FROM booking WHERE booking_id = ?', [$payment['booking_id']])
        ) : null;

        Flash::set($result['ok'] ? ($success ? 'success' : 'error') : 'error', $result['message']);
        $this->redirect($booking !== null ? 'booking/' . $booking['reference'] : 'movies');
    }

    /**
     * Server-to-server gateway callback (idempotent).
     */
    public function callback(): void
    {
        $gatewayRef = (string) $this->input('gateway_ref', '');
        $result     = (string) $this->input('result', '');
        $eventId    = (string) $this->input('event_id', '');
        $signature  = (string) $this->input('signature', '');

        $service = new PaymentService();
        if ($gatewayRef === '' || $eventId === '' || !$service->verifySignature($gatewayRef, $result, $signature)) {
            $this->json(['ok' => false, 'message' => 'Invalid callback signature.']);
        }

        $outcome = $service->handleResult($gatewayRef, $result === 'success', $eventId);
        $this->json($outcome);
    }
}
