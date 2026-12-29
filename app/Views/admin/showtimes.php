<div class="spread" style="margin-bottom:18px">
    <div>
        <h1 style="margin:0;font-size:24px">Showtimes</h1>
        <p class="muted small" style="margin:4px 0 0">A hall cannot host two overlapping shows; a 20-minute cleaning gap is enforced.</p>
    </div>
    <div class="row">
        <form method="get" action="<?= e(url('admin/showtimes')) ?>" class="row">
            <input type="date" name="date" value="<?= e($date ?? '') ?>">
            <button class="btn btn-soft btn-sm" type="submit">Filter</button>
        </form>
        <a class="btn" href="<?= e(url('admin/showtimes/new')) ?>">New showtime</a>
    </div>
</div>

<div class="panel">
    <div class="table-wrap">
        <table>
            <tr><th>Start</th><th>Movie</th><th>Branch / hall</th><th>Base price</th><th>Sold</th><th>Status</th><th></th></tr>
            <?php if ($showtimes === []): ?>
                <tr><td colspan="7" class="muted">No showtimes for this filter.</td></tr>
            <?php endif; ?>
            <?php foreach ($showtimes as $show): ?>
                <tr>
                    <td class="small"><?= e(dt((string) $show['start_time'])) ?></td>
                    <td><?= e($show['title']) ?><div class="small muted"><?= (int) $show['duration'] ?> min</div></td>
                    <td class="small"><?= e($show['branch_name']) ?> &middot; <?= e($show['hall_name']) ?></td>
                    <td><?= e(money((float) $show['base_price'])) ?></td>
                    <td class="small"><?= (int) $show['sold'] ?>/<?= (int) $show['capacity'] ?></td>
                    <td><?= status_badge((string) $show['status']) ?></td>
                    <td class="row">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/showtimes/' . $show['showtime_id'] . '/edit')) ?>">Edit</a>
                        <?php if ($show['status'] === 'Scheduled'): ?>
                            <form method="post" action="<?= e(url('admin/showtimes/' . $show['showtime_id'] . '/cancel')) ?>" data-confirm="Cancel this showtime and refund every paid booking in full?">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
