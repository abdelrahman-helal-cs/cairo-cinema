<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Payments through the (sandbox) gateway, cash sales at the counter, refunds.
 * Card data never reaches this application (requirement 10).
 */
final class PaymentService
{
    /**
     * Start an online payment for a pending booking and return the payment row.
     *
     * @return array{ok:bool,message:string,payment:?array<string,mixed>}
     */
    public function start(int $bookingId): array
    {
        $booking = DB::one('SELECT * FROM booking WHERE booking_id = ?', [$bookingId]);
        if ($booking === null) {
            return ['ok' => false, 'message' => 'Booking not found.', 'payment' => null];
        }
        if ($booking['status'] !== 'PendingPayment') {
            return ['ok' => false, 'message' => 'This booking is not waiting for payment.', 'payment' => null];
        }
        if ($booking['hold_expires_at'] !== null && strtotime((string) $booking['hold_expires_at']) < time()) {
            (new BookingService())->expireHolds();
            return ['ok' => false, 'message' => 'The seat hold expired. Please choose seats again.', 'payment' => null];
        }

        $existing = DB::one(
            "SELECT * FROM payment WHERE booking_id = ? AND status IN ('Pending','Failed') ORDER BY payment_id DESC LIMIT 1",
            [$bookingId]
        );

        if ($existing !== null && $existing['status'] === 'Pending') {
            return ['ok' => true, 'message' => 'Continue to the gateway.', 'payment' => $existing];
        }

        $gatewayRef = 'GW-' . strtoupper(bin2hex(random_bytes(8)));
        $paymentId  = DB::insert(
            "INSERT INTO payment (booking_id, amount, method, status, gateway_ref, created_at)
             VALUES (?, ?, 'Online', 'Pending', ?, NOW())",
            [$bookingId, $booking['total_amount'], $gatewayRef]
        );

        return [
            'ok'      => true,
            'message' => 'Payment started.',
            'payment' => DB::one('SELECT * FROM payment WHERE payment_id = ?', [$paymentId]),
        ];
    }

    /**
     * Cash sale at the counter: money is taken in person, so the payment is successful at once.
     *
     * @return array{ok:bool,message:string}
     */
    public function cash(int $bookingId): array
    {
        $booking = DB::one('SELECT * FROM booking WHERE booking_id = ?', [$bookingId]);
        if ($booking === null || $booking['status'] !== 'PendingPayment') {
            return ['ok' => false, 'message' => 'This booking cannot be paid at the counter.'];
        }

        DB::insert(
            "INSERT INTO payment (booking_id, amount, method, status, gateway_ref, created_at)
             VALUES (?, ?, 'Cash', 'Success', ?, NOW())",
            [$bookingId, $booking['total_amount'], 'CASH-' . strtoupper(bin2hex(random_bytes(5)))]
        );

        $ok = (new BookingService())->confirm($bookingId);
        return ['ok' => $ok, 'message' => $ok ? 'Cash received and tickets issued.' : 'Payment recorded but the hold had already expired.'];
    }

    /**
     * Handle a gateway result. Repeated callbacks for the same event are processed once.
     *
     * @return array{ok:bool,message:string,outcome:string}
     */
    public function handleResult(string $gatewayRef, bool $success, string $eventId): array
    {
        // Idempotency: the primary key on payment_event swallows duplicate callbacks.
        try {
            DB::insert('INSERT INTO payment_event (event_id, gateway_ref, received_at) VALUES (?, ?, NOW())', [$eventId, $gatewayRef]);
        } catch (\Throwable $e) {
            if (DB::isDuplicateKey($e)) {
                return ['ok' => true, 'message' => 'This gateway callback was already processed.', 'outcome' => 'duplicate'];
            }
            throw $e;
        }

        $payment = DB::one('SELECT * FROM payment WHERE gateway_ref = ?', [$gatewayRef]);
        if ($payment === null) {
            return ['ok' => false, 'message' => 'Unknown payment reference.', 'outcome' => 'unknown'];
        }
        if (in_array($payment['status'], ['Success', 'Refunded'], true)) {
            return ['ok' => true, 'message' => 'Payment was already completed.', 'outcome' => 'already_paid'];
        }

        $bookingId = (int) $payment['booking_id'];

        if (!$success) {
            DB::run("UPDATE payment SET status = 'Failed', updated_at = NOW() WHERE payment_id = ?", [$payment['payment_id']]);
            return ['ok' => true, 'message' => 'Payment failed. You can try again while the hold is still valid.', 'outcome' => 'failed'];
        }

        $booking = DB::one('SELECT * FROM booking WHERE booking_id = ?', [$bookingId]);
        $holdValid = $booking !== null
            && $booking['status'] === 'PendingPayment'
            && ($booking['hold_expires_at'] === null || strtotime((string) $booking['hold_expires_at']) >= time());

        if (!$holdValid) {
            // Money arrived after the hold ended: record the payment and refund it in full.
            DB::run("UPDATE payment SET status = 'Refunded', refund_amount = amount, refunded_at = NOW(), updated_at = NOW() WHERE payment_id = ?", [$payment['payment_id']]);
            DB::run("UPDATE booking SET status = 'Refunded', updated_at = NOW() WHERE booking_id = ? AND status IN ('Expired','PendingPayment')", [$bookingId]);
            DB::run("UPDATE booking_seat SET status = 'Released' WHERE booking_id = ? AND status = 'Locked'", [$bookingId]);
            (new NotificationService())->notify(
                $booking !== null && $booking['customer_id'] !== null ? (int) $booking['customer_id'] : null,
                $bookingId,
                'Payment refunded',
                'Your payment arrived after the seat hold expired, so the booking could not be confirmed and the full amount was refunded.'
            );
            return ['ok' => true, 'message' => 'The hold had expired; the payment was refunded in full.', 'outcome' => 'refunded'];
        }

        DB::run("UPDATE payment SET status = 'Success', updated_at = NOW() WHERE payment_id = ?", [$payment['payment_id']]);
        (new BookingService())->confirm($bookingId);

        return ['ok' => true, 'message' => 'Payment successful. Your tickets are ready.', 'outcome' => 'confirmed'];
    }

    /**
     * Record a refund against the booking's successful payment.
     */
    public function refund(int $bookingId, float $amount): bool
    {
        $payment = DB::one(
            "SELECT * FROM payment WHERE booking_id = ? AND status IN ('Success','RefundPending') ORDER BY payment_id DESC LIMIT 1",
            [$bookingId]
        );
        if ($payment === null) {
            return false;
        }

        // In production this calls the gateway refund API; the sandbox refund always succeeds.
        DB::run(
            "UPDATE payment SET status = 'Refunded', refund_amount = ?, refunded_at = NOW(), updated_at = NOW() WHERE payment_id = ?",
            [$amount, $payment['payment_id']]
        );
        return true;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function byGatewayRef(string $gatewayRef): ?array
    {
        return DB::one('SELECT * FROM payment WHERE gateway_ref = ?', [$gatewayRef]);
    }

    public function sign(string $gatewayRef, string $result): string
    {
        $secret = (string) Config::get('gateway.callback_secret', '');
        return hash_hmac('sha256', $gatewayRef . '|' . $result, $secret);
    }

    public function verifySignature(string $gatewayRef, string $result, string $signature): bool
    {
        return hash_equals($this->sign($gatewayRef, $result), $signature);
    }
}
