<?php
/** @var array<string,mixed>|null $movie */
/** @var array<string,string> $errors */
$isEdit = !empty($movie['movie_id']);
$action = $isEdit ? url('admin/movies/' . $movie['movie_id']) : url('admin/movies');
?>
<div class="spread" style="margin-bottom:18px">
    <h1 style="margin:0;font-size:24px"><?= $isEdit ? 'Edit movie' : 'New movie' ?></h1>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/movies')) ?>">Back</a>
</div>

<form class="panel" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="title">Title</label>
            <input id="title" type="text" name="title" required value="<?= e($movie['title'] ?? '') ?>">
            <?php if (isset($errors['title'])): ?><div class="field-error"><?= e($errors['title']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="duration">Duration (minutes)</label>
            <input id="duration" type="number" name="duration" min="1" required value="<?= e($movie['duration'] ?? '120') ?>">
            <?php if (isset($errors['duration'])): ?><div class="field-error"><?= e($errors['duration']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="language">Language</label>
            <input id="language" type="text" name="language" required value="<?= e($movie['language'] ?? 'English') ?>">
            <?php if (isset($errors['language'])): ?><div class="field-error"><?= e($errors['language']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="age_rating">Age rating</label>
            <input id="age_rating" type="text" name="age_rating" required value="<?= e($movie['age_rating'] ?? 'PG-13') ?>">
            <?php if (isset($errors['age_rating'])): ?><div class="field-error"><?= e($errors['age_rating']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="NowShowing" <?= (($movie['status'] ?? 'NowShowing') === 'NowShowing') ? 'selected' : '' ?>>Now showing</option>
                <option value="ComingSoon" <?= (($movie['status'] ?? '') === 'ComingSoon') ? 'selected' : '' ?>>Coming soon</option>
            </select>
        </div>
        <div class="field">
            <label for="release_date">Release date</label>
            <input id="release_date" type="date" name="release_date" value="<?= e(isset($movie['release_date']) ? (string) $movie['release_date'] : '') ?>">
        </div>
    </div>

    <div class="field">
        <label for="genres">Genres (comma separated)</label>
        <input id="genres" type="text" name="genres" value="<?= e($movie['genres'] ?? '') ?>" placeholder="Action, Drama">
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" required><?= e($movie['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><div class="field-error"><?= e($errors['description']) ?></div><?php endif; ?>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="poster_url">Poster path or URL</label>
            <input id="poster_url" type="text" name="poster_url" value="<?= e($movie['poster_url'] ?? 'assets/img/posters/poster1.svg') ?>">
        </div>
        <div class="field">
            <label for="trailer_url">Trailer link</label>
            <input id="trailer_url" type="text" name="trailer_url" value="<?= e($movie['trailer_url'] ?? '') ?>">
        </div>
    </div>

    <button class="btn" type="submit">Save movie</button>
</form>
