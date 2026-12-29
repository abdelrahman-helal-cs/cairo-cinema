<?php
/** @var array<string,mixed> $map */
/** @var array<int,int> $preselected */
$preselected = isset($preselected) ? $preselected : [];
$available = 0;
foreach ($map['rows'] as $rowSeats) {
    foreach ($rowSeats as $seat) {
        if ($seat['state'] === 'Available') { $available++; }
    }
}
?>
<div class="spread" style="margin-bottom:16px">
    <div>
        <h1 style="margin:0;font-size:24px"><?= e($map['title']) ?></h1>
        <p class="muted small" style="margin:4px 0 0">
            <?= e($map['branch_name']) ?> &middot; <?= e($map['hall_name']) ?> &middot;
            <?= e(dt((string) $map['start_time'])) ?> &middot; <?= (int) $map['duration'] ?> min
        </p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('movie/' . $map['movie_id'])) ?>">Back to showtimes</a>
</div>

<div class="grid" style="grid-template-columns:1fr 320px;gap:22px;align-items:start">
    <div class="panel">
        <div class="screen">Screen</div>

        <?php if ($map['status'] !== 'Scheduled'): ?>
            <div class="empty">This showtime is <?= e(strtolower((string) $map['status'])) ?> and cannot be booked.</div>
        <?php else: ?>
            <div class="seat-rows" data-seat-map data-max="<?= (int) cfg('booking.max_seats_per_booking', 10) ?>">
                <?php foreach ($map['rows'] as $rowLabel => $rowSeats): ?>
                    <div class="seat-row">
                        <span class="row-label"><?= e($rowLabel) ?></span>
                        <?php foreach ($rowSeats as $seat): ?>
                            <?php
                            $classes = ['seat'];
                            if ($seat['type'] === 'VIP') { $classes[] = 'is-vip'; }
                            if ($seat['state'] === 'Locked') { $classes[] = 'is-held'; }
                            if ($seat['state'] === 'Sold') { $classes[] = 'is-sold'; }
                            if ($seat['state'] === 'Blocked') { $classes[] = 'is-blocked'; }
                            if (in_array((int) $seat['seat_id'], array_map('intval', $preselected), true)) { $classes[] = 'is-preselected'; }
                            ?>
                            <button type="button"
                                    class="<?= e(implode(' ', $classes)) ?>"
                                    data-seat-id="<?= (int) $seat['seat_id'] ?>"
                                    data-price="<?= e(number_format((float) $seat['price'], 2, '.', '')) ?>"
                                    title="<?= e($seat['row_label'] . $seat['seat_number'] . ' - ' . $seat['type'] . ' - ' . money($seat['price']) . ' - ' . $seat['state']) ?>"
                                    <?= $seat['state'] === 'Available' ? '' : 'disabled' ?>>
                                <?= (int) $seat['seat_number'] ?>
                            </button>
                            <?php if ($seat['aisle_after']): ?><span class="aisle-gap"></span><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="seat-legend">
                <span><span class="legend-dot" style="background:#1d2532"></span>Available</span>
                <span><span class="legend-dot" style="background:#1d2532;border-color:rgba(240,193,75,.55)"></span>VIP</span>
                <span><span class="legend-dot" style="background:var(--accent);border-color:var(--accent)"></span>Selected</span>
                <span><span class="legend-dot" style="background:#3a2b16;border-color:#6b5220"></span>Held</span>
                <span><span class="legend-dot" style="background:#262b36;border-color:#262b36"></span>Sold</span>
                <span><span class="legend-dot" style="background:#191b21;border-color:#333"></span>Blocked</span>
            </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="panel">
            <h2 class="panel-title">Your selection</h2>
            <div class="summary-line"><span class="muted">Seats</span><span id="selected-count">0</span></div>
            <div class="summary-line total"><span>Total</span><span id="selected-total">0.00 EGP</span></div>
            <p class="small muted" id="seat-warning" style="min-height:18px;margin:8px 0 0"></p>

            <form method="get" action="<?= e(url('book/' . $map['showtime_id'])) ?>" class="row" style="margin-bottom:12px">
                <input type="number" name="suggest" min="2" max="<?= (int) cfg('booking.max_seats_per_booking', 10) ?>" value="2" style="width:76px">
                <button class="btn btn-ghost btn-sm" type="submit">Suggest adjacent</button>
            </form>

            <form method="post" action="<?= e(url('hold')) ?>" id="hold-form">
                <?= csrf_field() ?>
                <input type="hidden" name="showtime_id" value="<?= (int) $map['showtime_id'] ?>">
                <input type="hidden" name="mode" value="<?= $counterMode ? 'counter' : 'online' ?>">
                <div id="seat-inputs"></div>
                <button class="btn btn-block" type="submit" id="hold-submit" disabled>Select seats to continue</button>
            </form>
            <p class="small muted mt-2">Seats are held for <?= (int) cfg('booking.hold_minutes', 10) ?> minutes. A booking can contain 1 to <?= (int) cfg('booking.max_seats_per_booking', 10) ?> seats.</p>
        </div>

        <div class="panel panel-tight">
            <div class="summary-line"><span class="muted">Available seats</span><span><?= $available ?></span></div>
            <div class="summary-line"><span class="muted">Standard price</span><span><?= e(money((float) $map['base_price'])) ?></span></div>
            <div class="summary-line"><span class="muted">VIP price</span><span><?= e(money((float) $map['base_price'] * (float) cfg('booking.vip_multiplier', 1.5))) ?></span></div>
            <?php if ($counterMode): ?>
                <p class="small" style="color:var(--warn);margin:10px 0 0">Counter sale: payment is recorded as cash.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
