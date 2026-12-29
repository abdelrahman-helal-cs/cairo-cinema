<?php
/** @var array<string,mixed> $booking */
/** @var array<string,mixed> $quote */
$tickets = [];
foreach ($seats as $seat) {
    if (!empty($seat['qr_token'])) { $tickets[] = $seat; }
}
?>
<div class="spread" style="margin-bottom:16px">
    <div>
        <h1 style="margin:0;font-size:24px">Booking <?= e($booking['reference']) ?></h1>
        <p class="muted small" style="margin:4px 0 0"><?= e($booking['title']) ?> &middot; <?= e(dt((string) $booking['start_time'])) ?></p>
    </div>
    <div class="row">
        <?= status_badge((string) $booking['status']) ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('movie/' . $booking['movie_id'])) ?>">Movie page</a>
    </div>
</div>

<div class="grid" style="grid-template-columns:1fr 340px;gap:22px;align-items:start">
    <div class="stack">
        <div class="panel">
            <h2 class="panel-title">Show details</h2>
            <div class="summary-line"><span class="muted">Branch</span><span><?= e($booking['branch_name']) ?> (<?= e($booking['city']) ?>)</span></div>
            <div class="summary-line"><span class="muted">Hall</span><span><?= e($booking['hall_name']) ?></span></div>
            <div class="summary-line"><span class="muted">Starts</span><span><?= e(dt((string) $booking['start_time'])) ?></span></div>
            <div class="summary-line"><span class="muted">Seats</span><span>
                <?php
                $labels = [];
                foreach ($seats as $seat) {
                    $labels[] = $seat['row_label'] . $seat['seat_number'] . ' (' . $seat['status'] . ')';
                }
                echo e(implode(', ', $labels));
                ?>
            </span></div>
            <div class="summary-line"><span class="muted">Total</span><span><?= e(money((float) $booking['total_amount'])) ?></span></div>
            <?php if (!empty($booking['coupon_code'])): ?>
                <div class="summary-line"><span class="muted">Coupon</span><span><?= e($booking['coupon_code']) ?> (-<?= (int) $booking['discount_percent'] ?>%)</span></div>
            <?php endif; ?>
        </div>

        <?php if ($tickets !== []): ?>
            <div class="panel">
                <h2 class="panel-title">Your tickets</h2>
                <div class="grid grid-2">
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="ticket-card">
                            <div class="spread">
                                <div>
                                    <div class="small muted">Seat</div>
                                    <div style="font-size:20px;font-weight:800"><?= e($ticket['row_label'] . $ticket['seat_number']) ?></div>
                                    <div class="small muted"><?= e($ticket['type']) ?></div>
                                </div>
                                <div class="qr-box"><?= \App\Support\QrCode::svg((string) $ticket['qr_token'], 4, 2) ?></div>
                            </div>
                            <div class="spread" style="margin-top:10px">
                                <?= status_badge((string) $ticket['ticket_status']) ?>
                                <a class="small" href="<?= e(url('ticket/' . $ticket['qr_token'])) ?>">Open printable ticket &rarr;</a>
                            </div>
                            <div class="ticket-code" style="margin-top:8px"><?= e($ticket['qr_token']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="panel">
            <h2 class="panel-title">Payments</h2>
            <?php if ($payments === []): ?>
                <p class="small muted" style="margin:0">No payment recorded yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <tr><th>#</th><th>Method</th><th>Amount</th><th>Status</th><th>Refund</th><th>Created</th></tr>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= (int) $payment['payment_id'] ?></td>
                                <td><?= e($payment['method']) ?></td>
                                <td><?= e(money((float) $payment['amount'])) ?></td>
                                <td><?= status_badge((string) $payment['status']) ?></td>
                                <td><?= $payment['refund_amount'] !== null ? e(money((float) $payment['refund_amount'])) : '-' ?></td>
                                <td class="small muted"><?= e(dt((string) $payment['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <?php if ($booking['status'] === 'PendingPayment'): ?>
            <div class="panel">
                <h2 class="panel-title">Finish the payment</h2>
                <p class="small muted">This booking is still waiting for payment. The seats are held until the timer runs out.</p>
                <a class="btn btn-block" href="<?= e(url('checkout/' . $booking['reference'])) ?>">Continue to payment</a>
            </div>
        <?php endif; ?>

        <div class="panel">
            <h2 class="panel-title">Cancel this booking</h2>
            <?php if ($quote['allowed']): ?>
                <p class="small" style="margin:0 0 10px"><?= e($quote['reason']) ?></p>
                <div class="summary-line"><span class="muted">Refund</span><span><?= e(money((float) $quote['amount'])) ?> (<?= (int) $quote['percent'] ?>%)</span></div>
                <form method="post" action="<?= e(url('booking/' . $booking['reference'] . '/cancel')) ?>" data-confirm="Cancel this booking and release the seats?">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-block" type="submit">Cancel booking</button>
                </form>
            <?php else: ?>
                <p class="small muted" style="margin:0"><?= e($quote['reason']) ?></p>
            <?php endif; ?>
        </div>

        <div class="panel panel-tight">
            <div class="small muted">Customer</div>
            <div><?= e($booking['customer_name'] ?? 'Walk-in customer') ?></div>
            <?php if (!empty($booking['customer_phone'])): ?><div class="small muted"><?= e($booking['customer_phone']) ?></div><?php endif; ?>
            <?php if (!empty($booking['employee_name'])): ?><div class="small muted mt-1">Sold by <?= e($booking['employee_name']) ?></div><?php endif; ?>
        </div>
    </div>
</div>
