<div class="panel" style="max-width:620px;margin:0 auto">
    <h1 style="margin:0 0 6px;font-size:22px">Verify a ticket</h1>
    <p class="muted small" style="margin:0 0 16px">
        Scan the QR code with a scanner, or paste the ticket code. Entry is accepted from 30 minutes before the show until it ends,
        and only for your branch.
    </p>

    <form method="post" action="<?= e(url('scan')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="token">Ticket code</label>
            <input id="token" type="text" name="token" value="<?= e($token ?? '') ?>" placeholder="Paste the code from the QR" autofocus autocomplete="off">
        </div>
        <button class="btn btn-block" type="submit">Check ticket</button>
    </form>

    <?php if (isset($result) && is_array($result)): ?>
        <div class="panel mt-3" style="border-color: <?= $result['ok'] ? 'rgba(47,191,113,.6)' : 'rgba(239,68,68,.6)' ?>;background: <?= $result['ok'] ? 'rgba(47,191,113,.08)' : 'rgba(239,68,68,.08)' ?>">
            <h2 style="margin:0 0 8px;font-size:20px;color:<?= $result['ok'] ? 'var(--ok)' : 'var(--danger)' ?>">
                <?= $result['ok'] ? 'Entry accepted' : 'Rejected' ?>
            </h2>
            <p style="margin:0 0 12px"><?= e($result['reason']) ?></p>
            <?php if (!empty($result['ticket'])): ?>
                <?php $t = $result['ticket']; ?>
                <div class="summary-line"><span class="muted">Movie</span><span><?= e($t['title']) ?></span></div>
                <div class="summary-line"><span class="muted">Branch / hall</span><span><?= e($t['branch_name']) ?> &middot; <?= e($t['hall_name']) ?></span></div>
                <div class="summary-line"><span class="muted">Seat</span><span><?= e($t['row_label'] . $t['seat_number']) ?> (<?= e($t['type']) ?>)</span></div>
                <div class="summary-line"><span class="muted">Starts</span><span><?= e(dt((string) $t['start_time'])) ?></span></div>
                <div class="summary-line"><span class="muted">Booking</span><span><?= e($t['reference']) ?></span></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
