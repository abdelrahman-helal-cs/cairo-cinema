<?php /** @var array<string,mixed> $ticket */ ?>
<div class="spread no-print" style="margin-bottom:16px">
    <h1 style="margin:0;font-size:22px">Ticket <?= e($ticket['reference']) ?></h1>
    <div class="row">
        <button class="btn btn-soft btn-sm" onclick="window.print()" type="button">Print / save as PDF</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('booking/' . $ticket['reference'])) ?>">Back to booking</a>
    </div>
</div>

<div class="ticket-card" style="max-width:640px">
    <div class="spread" style="align-items:flex-start">
        <div>
            <div class="small muted"><?= e($appName) ?></div>
            <h2 style="margin:6px 0 2px;font-size:22px"><?= e($ticket['title']) ?></h2>
            <div class="small muted"><?= e($ticket['branch_name']) ?> &middot; <?= e($ticket['hall_name']) ?></div>
        </div>
        <?= status_badge((string) $ticket['status']) ?>
    </div>

    <div class="grid" style="grid-template-columns:1fr auto;gap:18px;margin-top:18px;align-items:center">
        <div>
            <div class="summary-line"><span class="muted">Date and time</span><span><?= e(dt((string) $ticket['start_time'])) ?></span></div>
            <div class="summary-line"><span class="muted">Seat</span><span><?= e($ticket['row_label'] . $ticket['seat_number']) ?> (<?= e($ticket['type']) ?>)</span></div>
            <div class="summary-line"><span class="muted">Booking</span><span><?= e($ticket['reference']) ?></span></div>
            <div class="summary-line"><span class="muted">Used at</span><span><?= $ticket['used_at'] !== null ? e(dt((string) $ticket['used_at'])) : '-' ?></span></div>
        </div>
        <div class="qr-box"><?= \App\Support\QrCode::svg((string) $ticket['qr_token'], 6, 3) ?></div>
    </div>

    <p class="small muted" style="margin:14px 0 0">Show this code at the entrance. Entry opens 30 minutes before the show and the code works once.</p>
    <div class="ticket-code"><?= e($ticket['qr_token']) ?></div>
</div>
