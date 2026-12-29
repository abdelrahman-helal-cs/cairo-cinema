<h1 style="margin:0 0 6px;font-size:24px">Box office</h1>
<p class="muted small" style="margin:0 0 20px">Sell seats at the counter (cash), find a booking by reference or phone, resend tickets, or cancel under the same policy.</p>

<div class="grid" style="grid-template-columns:1fr 340px;gap:22px;align-items:start">
    <div class="stack">
        <div class="panel">
            <h2 class="panel-title">Shows in the next 24 hours</h2>
            <?php if ($showtimes === []): ?>
                <p class="small muted" style="margin:0">No scheduled shows in this window.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <tr><th>Start</th><th>Movie</th><th>Branch / hall</th><th>Sold</th><th></th></tr>
                        <?php foreach ($showtimes as $show): ?>
                            <tr>
                                <td class="small"><?= e(dt((string) $show['start_time'], 'D H:i')) ?></td>
                                <td><?= e($show['title']) ?></td>
                                <td class="small muted"><?= e($show['branch_name']) ?> &middot; <?= e($show['hall_name']) ?></td>
                                <td class="small"><?= (int) $show['sold'] ?>/<?= (int) $show['capacity'] ?></td>
                                <td><a class="btn btn-soft btn-sm" href="<?= e(url('book/' . $show['showtime_id'] . '?mode=counter')) ?>">Sell seats</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2 class="panel-title">Find a booking</h2>
            <form method="get" action="<?= e(url('staff/counter')) ?>" class="row">
                <input type="search" name="q" placeholder="Reference, phone or email" value="<?= e($query) ?>" style="flex:1;min-width:200px">
                <button class="btn" type="submit">Search</button>
            </form>

            <?php if ($query !== ''): ?>
                <div class="table-wrap mt-2">
                    <?php if ($results === []): ?>
                        <p class="small muted">No booking matched "<?= e($query) ?>".</p>
                    <?php else: ?>
                        <table>
                            <tr><th>Reference</th><th>Customer</th><th>Movie</th><th>Status</th><th>Total</th><th></th></tr>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['reference']) ?></strong></td>
                                    <td class="small"><?= e($row['customer_name'] ?? 'Walk-in') ?><div class="muted"><?= e($row['customer_phone'] ?? '') ?></div></td>
                                    <td class="small"><?= e($row['title']) ?><div class="muted"><?= e(dt((string) $row['start_time'], 'D H:i')) ?></div></td>
                                    <td><?= status_badge((string) $row['status']) ?></td>
                                    <td><?= e(money((float) $row['total_amount'])) ?></td>
                                    <td><a class="btn btn-ghost btn-sm" href="<?= e(url('booking/' . $row['reference'])) ?>">Open</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="panel">
            <h2 class="panel-title">Resend tickets</h2>
            <form method="post" action="<?= e(url('staff/counter/resend')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="reference">Booking reference</label>
                    <input id="reference" type="text" name="reference" placeholder="BK..." required>
                </div>
                <button class="btn btn-soft btn-block" type="submit">Send tickets again</button>
            </form>
            <p class="small muted mt-2">Messages are written to storage/mail/notifications.log in this sandbox.</p>
        </div>

        <div class="panel panel-tight">
            <div class="small muted">Cash policy</div>
            <p class="small" style="margin:6px 0 0">Counter sales are recorded as cash, confirmed at once and get the same QR tickets as online sales.</p>
        </div>
    </div>
</div>
