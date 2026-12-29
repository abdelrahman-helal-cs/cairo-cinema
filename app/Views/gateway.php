<?php /** @var array<string,mixed> $payment */ ?>
<div class="panel" style="max-width:520px;margin:20px auto 0">
    <div class="spread" style="margin-bottom:6px">
        <h1 style="margin:0;font-size:20px"><?= e($gatewayName) ?></h1>
        <span class="badge badge-info">Sandbox</span>
    </div>
    <p class="muted small" style="margin:0 0 18px">
        This page stands in for the external payment gateway. No card number is stored by the cinema system.
    </p>

    <div class="summary-line"><span class="muted">Merchant</span><span><?= e($appName) ?></span></div>
    <div class="summary-line"><span class="muted">Booking</span><span><?= e($booking['reference'] ?? '-') ?></span></div>
    <div class="summary-line"><span class="muted">Movie</span><span><?= e($booking['title'] ?? '-') ?></span></div>
    <div class="summary-line total"><span>Amount</span><span><?= e(money((float) $payment['amount'])) ?></span></div>
    <div class="summary-line"><span class="muted">Transaction</span><span class="small"><?= e($payment['gateway_ref']) ?></span></div>

    <form method="post" action="<?= e(url('gateway/' . $payment['gateway_ref'])) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <input type="hidden" name="signature" value="<?= e($signOk) ?>">
        <button class="btn btn-block" type="submit" name="action" value="pay">Pay <?= e(money((float) $payment['amount'])) ?></button>
    </form>
    <form method="post" action="<?= e(url('gateway/' . $payment['gateway_ref'])) ?>" style="margin-top:10px">
        <?= csrf_field() ?>
        <input type="hidden" name="signature" value="<?= e($signFail) ?>">
        <button class="btn btn-ghost btn-block" type="submit" name="action" value="fail">Simulate a failed payment</button>
    </form>
</div>
