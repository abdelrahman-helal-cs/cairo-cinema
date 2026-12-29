<?php /** @var array<string,mixed> $stats */ ?>
<div class="spread" style="margin-bottom:18px">
    <div>
        <h1 style="margin:0;font-size:24px">Dashboard</h1>
        <p class="muted small" style="margin:4px 0 0">Today at a glance<?= $branchId !== null ? ' for your branch' : '' ?>.</p>
    </div>
    <div class="row">
        <a class="btn btn-soft btn-sm" href="<?= e(url('admin/showtimes/new')) ?>">New showtime</a>
        <a class="btn btn-soft btn-sm" href="<?= e(url('admin/reports')) ?>">Reports</a>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:22px">
    <div class="stat"><div class="stat-value"><?= e(money($stats['today_revenue'])) ?></div><div class="stat-label">Revenue today</div></div>
    <div class="stat"><div class="stat-value"><?= (int) $stats['today_bookings'] ?></div><div class="stat-label">Bookings today</div></div>
    <div class="stat"><div class="stat-value"><?= (int) $stats['showtimes'] ?></div><div class="stat-label">Upcoming showtimes</div></div>
    <div class="stat"><div class="stat-value"><?= (int) $stats['movies'] ?></div><div class="stat-label">Movies</div></div>
</div>

<div class="panel">
    <h2 class="panel-title">Latest bookings</h2>
    <?php if ($recent === []): ?>
        <p class="small muted" style="margin:0">No bookings yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <tr><th>Reference</th><th>Customer</th><th>Movie</th><th>Show</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><strong><?= e($row['reference']) ?></strong><div class="small muted"><?= e(dt((string) $row['created_at'], 'd M H:i')) ?></div></td>
                        <td class="small"><?= e($row['customer_name'] ?? 'Walk-in') ?></td>
                        <td class="small"><?= e($row['title']) ?></td>
                        <td class="small"><?= e($row['branch_name']) ?> &middot; <?= e($row['hall_name']) ?><div class="muted"><?= e(dt((string) $row['start_time'], 'D d M H:i')) ?></div></td>
                        <td><?= (int) $row['seats'] ?></td>
                        <td><?= e(money((float) $row['total_amount'])) ?></td>
                        <td><?= status_badge((string) $row['status']) ?></td>
                        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('booking/' . $row['reference'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
