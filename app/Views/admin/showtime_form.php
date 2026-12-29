<?php
/** @var array<string,mixed>|null $showtime */
$isEdit = !empty($showtime['showtime_id']);
$action = $isEdit ? url('admin/showtimes/' . $showtime['showtime_id']) : url('admin/showtimes');
$startValue = '';
if ($isEdit && !empty($showtime['start_time'])) {
    $startValue = date('Y-m-d\TH:i', strtotime((string) $showtime['start_time']));
}
?>
<div class="spread" style="margin-bottom:18px">
    <h1 style="margin:0;font-size:24px"><?= $isEdit ? 'Edit showtime' : 'New showtime' ?></h1>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/showtimes')) ?>">Back</a>
</div>

<form class="panel" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="movie_id">Movie</label>
            <select id="movie_id" name="movie_id" required>
                <?php foreach ($movies as $movie): ?>
                    <option value="<?= (int) $movie['movie_id'] ?>" <?= (isset($showtime['movie_id']) && (int) $showtime['movie_id'] === (int) $movie['movie_id']) ? 'selected' : '' ?>>
                        <?= e($movie['title']) ?> (<?= (int) $movie['duration'] ?> min)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['movie_id'])): ?><div class="field-error"><?= e($errors['movie_id']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="hall_id">Hall</label>
            <select id="hall_id" name="hall_id" required>
                <?php foreach ($halls as $hall): ?>
                    <option value="<?= (int) $hall['hall_id'] ?>" <?= (isset($showtime['hall_id']) && (int) $showtime['hall_id'] === (int) $hall['hall_id']) ? 'selected' : '' ?>>
                        <?= e($hall['branch_name']) ?> &middot; <?= e($hall['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['hall_id'])): ?><div class="field-error"><?= e($errors['hall_id']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="start_time">Start</label>
            <input id="start_time" type="datetime-local" name="start_time" required value="<?= e($startValue) ?>">
            <?php if (isset($errors['start_time'])): ?><div class="field-error"><?= e($errors['start_time']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="base_price">Base price (EGP)</label>
            <input id="base_price" type="number" step="0.5" min="1" name="base_price" required value="<?= e($showtime['base_price'] ?? '120') ?>">
            <?php if (isset($errors['base_price'])): ?><div class="field-error"><?= e($errors['base_price']) ?></div><?php endif; ?>
        </div>
    </div>
    <button class="btn" type="submit">Save showtime</button>
</form>
