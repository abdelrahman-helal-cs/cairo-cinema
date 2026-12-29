<h1 style="margin:0 0 18px;font-size:24px">Staff accounts</h1>

<div class="grid" style="grid-template-columns:1fr 360px;gap:22px;align-items:start">
    <div class="panel">
        <div class="table-wrap">
            <table>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>State</th><th></th></tr>
                <?php foreach ($staff as $member): ?>
                    <tr>
                        <td><strong><?= e($member['name']) ?></strong><div class="small muted"><?= e($member['phone']) ?></div></td>
                        <td class="small"><?= e($member['email']) ?></td>
                        <td><?= e((string) $member['staff_role']) ?></td>
                        <td class="small"><?= e($member['branch_name'] ?? '-') ?></td>
                        <td><?= (int) $member['active'] === 1 ? '<span class="badge badge-ok">Active</span>' : '<span class="badge badge-danger">Disabled</span>' ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/staff/' . $member['user_id'] . '/toggle')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $member['active'] === 1 ? 'Disable' : 'Enable' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <p class="small muted mt-2">Staff accounts are created only by the administrator. A manager only sees their own branch.</p>
    </div>

    <form class="panel" method="post" action="<?= e(url('admin/staff')) ?>">
        <?= csrf_field() ?>
        <h2 class="panel-title">Create a staff account</h2>
        <div class="field"><label for="name">Name</label><input id="name" type="text" name="name" required></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" type="text" name="phone"></div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required></div>
        <div class="field">
            <label for="staff_role">Role</label>
            <select id="staff_role" name="staff_role">
                <option value="Counter">Counter (box office)</option>
                <option value="Inspector">Inspector (scanner)</option>
                <option value="Manager">Cinema manager</option>
            </select>
        </div>
        <div class="field">
            <label for="branch_id">Branch</label>
            <select id="branch_id" name="branch_id">
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['branch_id'] ?>"><?= e($branch['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-block" type="submit">Create account</button>
    </form>
</div>
