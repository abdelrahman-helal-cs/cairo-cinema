<h1 style="margin:0 0 18px;font-size:24px">Branches</h1>

<div class="grid" style="grid-template-columns:1fr 360px;gap:22px;align-items:start">
    <div class="panel">
        <div class="table-wrap">
            <table>
                <tr><th>Branch</th><th>City</th><th>Address</th><th>Phone</th><th>Halls</th><th>Future shows</th><th>State</th><th></th></tr>
                <?php foreach ($branches as $branch): ?>
                    <tr>
                        <td><strong><?= e($branch['name']) ?></strong></td>
                        <td><?= e($branch['city']) ?></td>
                        <td class="small muted"><?= e($branch['address']) ?></td>
                        <td class="small"><?= e($branch['phone']) ?></td>
                        <td><?= (int) $branch['halls'] ?></td>
                        <td><?= (int) $branch['future_shows'] ?></td>
                        <td><?= (int) $branch['active'] === 1 ? '<span class="badge badge-ok">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/branches/' . $branch['branch_id'] . '/toggle')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $branch['active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <p class="small muted mt-2">A branch with future confirmed bookings cannot be deactivated until its showtimes are cancelled.</p>
    </div>

    <form class="panel" method="post" action="<?= e(url('admin/branches')) ?>">
        <?= csrf_field() ?>
        <h2 class="panel-title">Add a branch</h2>
        <div class="field"><label for="name">Name</label><input id="name" type="text" name="name" required></div>
        <div class="field"><label for="city">City</label><input id="city" type="text" name="city" required></div>
        <div class="field"><label for="address">Address</label><input id="address" type="text" name="address" required></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" type="text" name="phone" required></div>
        <button class="btn btn-block" type="submit">Create branch</button>
    </form>
</div>
