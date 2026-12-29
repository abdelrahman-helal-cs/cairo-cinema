<h1 style="margin:0 0 18px;font-size:24px">Coupons</h1>

<div class="grid" style="grid-template-columns:1fr 340px;gap:22px;align-items:start">
    <div class="panel">
        <div class="table-wrap">
            <table>
                <tr><th>Code</th><th>Discount</th><th>Expires</th><th>Used / limit</th><th></th></tr>
                <?php if ($coupons === []): ?>
                    <tr><td colspan="5" class="muted">No coupons yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td><strong><?= e($coupon['code']) ?></strong></td>
                        <td><?= (int) $coupon['discount_percent'] ?>%</td>
                        <td class="small"><?= e(dt((string) $coupon['expiry_date'], 'd M Y')) ?></td>
                        <td><?= (int) $coupon['used_count'] ?> / <?= (int) $coupon['usage_limit'] ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/coupons/' . $coupon['coupon_id'] . '/delete')) ?>" data-confirm="Delete this coupon?">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <form class="panel" method="post" action="<?= e(url('admin/coupons')) ?>">
        <?= csrf_field() ?>
        <h2 class="panel-title">New coupon</h2>
        <div class="field"><label for="code">Code</label><input id="code" type="text" name="code" required placeholder="CINEMA10"></div>
        <div class="field"><label for="discount_percent">Discount %</label><input id="discount_percent" type="number" name="discount_percent" min="1" max="100" required value="10"></div>
        <div class="field"><label for="expiry_date">Expires</label><input id="expiry_date" type="date" name="expiry_date" required value="<?= e(date('Y-m-d', strtotime('+60 days'))) ?>"></div>
        <div class="field"><label for="usage_limit">Usage limit</label><input id="usage_limit" type="number" name="usage_limit" min="1" required value="100"></div>
        <button class="btn btn-block" type="submit">Create coupon</button>
    </form>
</div>
