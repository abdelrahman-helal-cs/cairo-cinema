<?php /** @var array<string,mixed> $booking */ ?>
<div class="spread" style="margin-bottom:16px">
    <div>
        <h1 style="margin:0;font-size:24px">Review and pay</h1>
        <p class="muted small" style="margin:4px 0 0">Booking <strong><?= e($booking['reference']) ?></strong> &middot; seats are held until the timer ends</p>
    </div>
    <div class="countdown" id="countdown" data-seconds="<?= (int) $remaining ?>">--:--</div>
</div>

<div class="grid" style="grid-template-columns:1fr 340px;gap:22px;align-items:start">
    <div class="stack">
        <div class="panel">
            <h2 class="panel-title"><?= e($booking['title']) ?></h2>
            <div class="summary-line"><span class="muted">Branch</span><span><?= e($booking['branch_name']) ?> (<?= e($booking['city']) ?>)</span></div>
            <div class="summary-line"><span class="muted">Hall</span><span><?= e($booking['hall_name']) ?></span></div>
            <div class="summary-line"><span class="muted">Starts</span><span><?= e(dt((string) $booking['start_time'])) ?></span></div>
            <div class="summary-line"><span class="muted">Duration</span><span><?= (int) $booking['duration'] ?> minutes</span></div>
            <div class="summary-line"><span class="muted">Seats</span><span>
                <?php
                $labels = [];
                foreach ($seats as $seat) {
                    $labels[] = $seat['row_label'] . $seat['seat_number'] . ($seat['type'] === 'VIP' ? ' (VIP)' : '');
                }
                echo e(implode(', ', $labels));
                ?>
            </span></div>
        </div>

        <div class="panel">
            <h2 class="panel-title">Coupon</h2>
            <?php if (!empty($booking['coupon_code'])): ?>
                <p class="small" style="margin:0 0 12px">Applied: <strong><?= e($booking['coupon_code']) ?></strong> (-<?= (int) $booking['discount_percent'] ?>%)</p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('checkout/' . $booking['reference'])) ?>" class="row">
                <?= csrf_field() ?>
                <input type="text" name="code" placeholder="Coupon code" style="flex:1;min-width:160px" value="">
                <button class="btn btn-soft" type="submit">Apply</button>
            </form>
            <p class="small muted mt-2">Try CINEMA10 or STUDENT25.</p>
        </div>

        <div class="panel">
            <h2 class="panel-title">How payment works</h2>
            <p class="small muted" style="margin:0">
                Online payment opens the sandbox gateway page. A failed payment creates no ticket and you can retry while the
                hold is still valid. If the hold expires before the payment succeeds, the money is refunded in full.
            </p>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Order summary</h2>
        <?php $seatsTotal = 0.0; foreach ($seats as $seat) { $seatsTotal += (float) $seat['price']; } ?>
        <?php foreach ($seats as $seat): ?>
            <div class="summary-line">
                <span class="muted">Seat <?= e($seat['row_label'] . $seat['seat_number']) ?> <span class="small"><?= e($seat['type']) ?></span></span>
                <span><?= e(money((float) $seat['price'])) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="summary-line"><span class="muted">Subtotal</span><span><?= e(money($seatsTotal)) ?></span></div>
        <?php if ((float) $booking['total_amount'] < $seatsTotal): ?>
            <div class="summary-line" style="color:var(--ok)"><span>Coupon discount</span><span>-<?= e(money($seatsTotal - (float) $booking['total_amount'])) ?></span></div>
        <?php endif; ?>
        <div class="summary-line total"><span>Total</span><span><?= e(money((float) $booking['total_amount'])) ?></span></div>

        <?php if ($counterMode): ?>
            <form method="post" action="<?= e(url('staff/counter/cash/' . $booking['reference'])) ?>" style="margin-top:14px">
                <?= csrf_field() ?>
                <button class="btn btn-block" type="submit">Cash received - issue tickets</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('pay/' . $booking['reference'])) ?>" style="margin-top:14px">
                <?= csrf_field() ?>
                <button class="btn btn-block" type="submit" id="pay-button">Pay <?= e(money((float) $booking['total_amount'])) ?></button>
            </form>
        <?php endif; ?>
        <p class="small muted" id="hold-expired-note" style="display:none;color:var(--warn)">
            The hold expired. The seats went back on sale; please choose seats again.
        </p>
        <form method="post" action="<?= e(url('booking/' . $booking['reference'] . '/cancel')) ?>" data-confirm="Release these seats and cancel the booking?" style="margin-top:10px">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm btn-block" type="submit">Release seats</button>
        </form>
    </div>
</div>
