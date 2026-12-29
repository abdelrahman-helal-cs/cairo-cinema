<?php /** @var array<string,mixed> $summary */ ?>
<div class="spread" style="margin-bottom:18px">
    <div>
        <h1 style="margin:0;font-size:24px">Reports</h1>
        <p class="muted small" style="margin:4px 0 0">Sales, revenue, refunds and seat occupancy.</p>
    </div>
    <a class="btn btn-soft btn-sm" href="<?= e(url('admin/reports/csv') . '?' . http_build_query(array_filter([
        'from' => $filters['from'], 'to' => $filters['to'],
        'branch_id' => $filters['branch_id'], 'movie_id' => $filters['movie_id'],
    ]))) ?>">Export CSV</a>
</div>

<form class="panel panel-tight" method="get" action="<?= e(url('admin/reports')) ?>" style="margin-bottom:20px">
    <div class="form-grid">
        <div><label for="from">From</label><input id="from" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
        <div><label for="to">To</label><input id="to" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
        <div>
            <label for="branch_id">Branch</label>
            <select id="branch_id" name="branch_id" <?= $branchLocked ? 'disabled' : '' ?>>
                <option value="">All branches</option>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['branch_id'] ?>" <?= ($filters['branch_id'] !== null && (int) $filters['branch_id'] === (int) $branch['branch_id']) ? 'selected' : '' ?>><?= e($branch['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="movie_id">Movie</label>
            <select id="movie_id" name="movie_id">
                <option value="">All movies</option>
                <?php foreach ($movies as $movie): ?>
                    <option value="<?= (int) $movie['movie_id'] ?>" <?= ($filters['movie_id'] !== null && (int) $filters['movie_id'] === (int) $movie['movie_id']) ? 'selected' : '' ?>><?= e($movie['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><button class="btn btn-block" type="submit">Apply</button></div>
    </div>
</form>

<div class="grid grid-4" style="margin-bottom:22px">
    <div class="stat"><div class="stat-value"><?= e(money($summary['gross'])) ?></div><div class="stat-label">Gross revenue</div></div>
    <div class="stat"><div class="stat-value"><?= e(money($summary['refunds'])) ?></div><div class="stat-label">Refunds</div></div>
    <div class="stat"><div class="stat-value"><?= e(money($summary['net'])) ?></div><div class="stat-label">Net revenue</div></div>
    <div class="stat"><div class="stat-value"><?= (int) $summary['seats'] ?></div><div class="stat-label">Seats sold (<?= (int) $summary['bookings'] ?> bookings)</div></div>
</div>

<div class="grid grid-2">
    <div class="panel">
        <h2 class="panel-title">Revenue by day</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Date</th><th>Payments</th><th>Gross</th><th>Refunds</th></tr>
                <?php if ($byDay === []): ?><tr><td colspan="4" class="muted">No payments in this range.</td></tr><?php endif; ?>
                <?php foreach ($byDay as $row): ?>
                    <tr>
                        <td><?= e(dt((string) $row['day'], 'd M Y')) ?></td>
                        <td><?= (int) $row['payments'] ?></td>
                        <td><?= e(money((float) $row['gross'])) ?></td>
                        <td><?= e(money((float) $row['refunds'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Revenue by movie</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Movie</th><th>Payments</th><th>Gross</th><th>Refunds</th></tr>
                <?php if ($byMovie === []): ?><tr><td colspan="4" class="muted">No payments in this range.</td></tr><?php endif; ?>
                <?php foreach ($byMovie as $row): ?>
                    <tr>
                        <td><?= e($row['title']) ?></td>
                        <td><?= (int) $row['payments'] ?></td>
                        <td><?= e(money((float) $row['gross'])) ?></td>
                        <td><?= e(money((float) $row['refunds'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>

<div class="panel mt-3">
    <h2 class="panel-title">Occupancy by showtime</h2>
    <div class="table-wrap">
        <table>
            <tr><th>Show</th><th>Movie</th><th>Branch / hall</th><th>Sold</th><th>Capacity</th><th>Occupancy</th></tr>
            <?php if ($occupancy === []): ?><tr><td colspan="6" class="muted">No showtimes in this range.</td></tr><?php endif; ?>
            <?php foreach ($occupancy as $row): ?>
                <?php $pct = (int) $row['capacity'] > 0 ? round((int) $row['sold'] * 100 / (int) $row['capacity']) : 0; ?>
                <tr>
                    <td class="small"><?= e(dt((string) $row['start_time'], 'D d M H:i')) ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td class="small muted"><?= e($row['branch_name']) ?> &middot; <?= e($row['hall_name']) ?></td>
                    <td><?= (int) $row['sold'] ?></td>
                    <td><?= (int) $row['capacity'] ?></td>
                    <td><?= $pct ?>%</td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
