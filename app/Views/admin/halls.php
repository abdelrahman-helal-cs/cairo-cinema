<h1 style="margin:0 0 18px;font-size:24px">Halls and seats</h1>

<div class="grid" style="grid-template-columns:1fr 360px;gap:22px;align-items:start">
    <div class="panel">
        <div class="table-wrap">
            <table>
                <tr><th>Hall</th><th>Branch</th><th>Seats</th><th>VIP seats</th><th></th></tr>
                <?php foreach ($halls as $hall): ?>
                    <tr>
                        <td><strong><?= e($hall['name']) ?></strong></td>
                        <td><?= e($hall['branch_name']) ?><div class="small muted"><?= e($hall['city']) ?></div></td>
                        <td><?= (int) $hall['seats'] ?></td>
                        <td><?= (int) $hall['vip_seats'] ?></td>
                        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/halls/' . $hall['hall_id'] . '/seats')) ?>">Seat layout</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <form class="panel" method="post" action="<?= e(url('admin/halls')) ?>">
        <?= csrf_field() ?>
        <h2 class="panel-title">Add a hall</h2>
        <div class="field">
            <label for="branch_id">Branch</label>
            <select id="branch_id" name="branch_id" required>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['branch_id'] ?>"><?= e($branch['name']) ?> (<?= e($branch['city']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label for="name">Hall name</label><input id="name" type="text" name="name" required placeholder="Hall 3"></div>
        <button class="btn btn-block" type="submit">Create hall</button>
        <p class="small muted mt-2">A new hall starts with 5 rows of 10 seats, rows A and B VIP, aisle after seat 5. Change it on the seat layout page.</p>
    </form>
</div>
