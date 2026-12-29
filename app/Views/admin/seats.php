<?php /** @var array<string,mixed> $hall */ ?>
<div class="spread" style="margin-bottom:18px">
    <div>
        <h1 style="margin:0;font-size:24px"><?= e($hall['name']) ?></h1>
        <p class="muted small" style="margin:4px 0 0"><?= e($hall['branch_name']) ?> &middot; click a seat to block or unblock it</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/halls')) ?>">Back to halls</a>
</div>

<div class="grid" style="grid-template-columns:1fr 340px;gap:22px;align-items:start">
    <div class="panel">
        <div class="seat-rows">
            <?php foreach ($rows as $rowLabel => $seats): ?>
                <div class="seat-row">
                    <span class="row-label"><?= e($rowLabel) ?></span>
                    <?php foreach ($seats as $seat): ?>
                        <form method="post" action="<?= e(url('admin/seats/' . $seat['seat_id'] . '/block')) ?>" style="display:inline">
                            <?= csrf_field() ?>
                            <button type="submit"
                                    class="seat <?= $seat['type'] === 'VIP' ? 'is-vip' : '' ?> <?= (int) $seat['blocked'] === 1 ? 'is-blocked' : '' ?>"
                                    title="<?= e($seat['row_label'] . $seat['seat_number'] . ' - ' . $seat['type'] . ((int) $seat['blocked'] === 1 ? ' - blocked' : '')) ?>">
                                <?= (int) $seat['seat_number'] ?>
                            </button>
                        </form>
                        <?php if ((int) $seat['aisle_after'] === 1): ?><span class="aisle-gap"></span><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="seat-legend">
            <span><span class="legend-dot" style="background:#1d2532"></span>Standard</span>
            <span><span class="legend-dot" style="background:#1d2532;border-color:rgba(240,193,75,.55)"></span>VIP</span>
            <span><span class="legend-dot" style="background:#191b21;border-color:#333"></span>Blocked</span>
        </div>
    </div>

    <div class="stack">
        <form class="panel" method="post" action="<?= e(url('admin/halls/' . $hall['hall_id'] . '/seats')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_row">
            <h2 class="panel-title">Add a row</h2>
            <div class="field"><label for="seats_per_row">Seats in the row</label><input id="seats_per_row" type="number" name="seats_per_row" value="10" min="1" max="30"></div>
            <div class="field"><label for="aisle_after">Aisle after seat</label><input id="aisle_after" type="number" name="aisle_after" value="5" min="0" max="30"></div>
            <label class="checkbox"><input type="checkbox" name="vip" value="1"> VIP row</label>
            <button class="btn btn-soft btn-block mt-2" type="submit">Add row</button>
        </form>

        <form class="panel" method="post" action="<?= e(url('admin/halls/' . $hall['hall_id'] . '/seats')) ?>" data-confirm="Remove this row of seats?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove_row">
            <h2 class="panel-title">Remove a row</h2>
            <div class="field">
                <label for="row_label">Row</label>
                <select id="row_label" name="row_label">
                    <?php foreach (array_keys($rows) as $rowLabel): ?>
                        <option value="<?= e($rowLabel) ?>"><?= e($rowLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-ghost btn-block" type="submit">Remove row</button>
            <p class="small muted mt-2">A row with seats booked for a future show cannot be removed.</p>
        </form>
    </div>
</div>
