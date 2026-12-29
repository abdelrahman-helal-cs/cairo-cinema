<h1 style="margin:0 0 6px;font-size:24px">My bookings</h1>
<p class="muted small" style="margin:0 0 22px">Upcoming shows first. Cancellations follow the refund policy: 100% up to 24 hours before, 50% from 2 to 24 hours, none under 2 hours.</p>

<h2 style="font-size:18px;margin:0 0 12px">Upcoming</h2>
<?php if ($upcoming === []): ?>
    <div class="empty">No upcoming bookings. <a href="<?= e(url('movies')) ?>">Find a movie</a>.</div>
<?php else: ?>
    <div class="table-wrap panel panel-tight" style="padding:6px 10px">
        <table>
            <tr><th>Reference</th><th>Movie</th><th>When</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr>
            <?php foreach ($upcoming as $booking): ?>
                <tr>
                    <td><strong><?= e($booking['reference']) ?></strong></td>
                    <td><?= e($booking['title']) ?><div class="small muted"><?= e($booking['branch_name']) ?> &middot; <?= e($booking['hall_name']) ?></div></td>
                    <td class="small"><?= e(dt((string) $booking['start_time'])) ?></td>
                    <td><?= (int) $booking['seat_count'] ?></td>
                    <td><?= e(money((float) $booking['total_amount'])) ?></td>
                    <td><?= status_badge((string) $booking['status']) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= e(url('booking/' . $booking['reference'])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>

<h2 style="font-size:18px;margin:28px 0 12px">Past</h2>
<?php if ($past === []): ?>
    <div class="empty">Nothing here yet.</div>
<?php else: ?>
    <div class="table-wrap panel panel-tight" style="padding:6px 10px">
        <table>
            <tr><th>Reference</th><th>Movie</th><th>When</th><th>Total</th><th>Status</th><th></th></tr>
            <?php foreach ($past as $booking): ?>
                <tr>
                    <td><?= e($booking['reference']) ?></td>
                    <td><?= e($booking['title']) ?></td>
                    <td class="small"><?= e(dt((string) $booking['start_time'])) ?></td>
                    <td><?= e(money((float) $booking['total_amount'])) ?></td>
                    <td><?= status_badge((string) $booking['status']) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= e(url('booking/' . $booking['reference'])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>
