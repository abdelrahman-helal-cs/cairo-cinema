<?php /** @var array<string,mixed> $movie */ ?>
<div class="grid" style="grid-template-columns:260px 1fr;gap:26px;align-items:start">
    <div>
        <img class="poster" style="border-radius:14px;border:1px solid var(--border)" src="<?= e(media($movie['poster_url'] ?? '')) ?>" alt="<?= e($movie['title']) ?> poster">
    </div>
    <div class="stack">
        <div>
            <h1 style="margin:0 0 8px;font-size:30px;letter-spacing:-.02em"><?= e($movie['title']) ?></h1>
            <div class="row small muted">
                <span class="badge badge-muted"><?= (int) $movie['duration'] ?> min</span>
                <span class="badge badge-muted"><?= e($movie['language']) ?></span>
                <span class="badge badge-muted"><?= e($movie['age_rating']) ?></span>
                <?php foreach ($movie['genres'] as $genre): ?>
                    <span class="badge badge-muted"><?= e($genre) ?></span>
                <?php endforeach; ?>
                <?php if ($movie['status'] === 'ComingSoon'): ?><span class="badge badge-info">Coming soon</span><?php endif; ?>
            </div>
        </div>
        <p style="margin:0;color:#cbd2df"><?= nl2br(e($movie['description'])) ?></p>
        <?php if (!empty($movie['trailer_url'])): ?>
            <p class="small" style="margin:0"><a class="muted" href="<?= e($movie['trailer_url']) ?>" target="_blank" rel="noopener">Watch the trailer &rarr;</a></p>
        <?php endif; ?>
    </div>
</div>

<h2 style="margin:32px 0 12px;font-size:19px">Showtimes</h2>

<?php if ($groups === []): ?>
    <div class="empty">
        <strong>No showtimes are scheduled yet.</strong><br>
        <span class="small">Check back soon, or browse another movie.</span>
    </div>
<?php else: ?>
    <?php foreach ($groups as $group): ?>
        <div class="panel" style="margin-bottom:16px">
            <div class="spread" style="margin-bottom:12px">
                <h3 style="margin:0;font-size:16px"><?= e($group['branch_name']) ?> <span class="muted small">&middot; <?= e($group['city']) ?></span></h3>
            </div>
            <?php foreach ($group['dates'] as $day => $shows): ?>
                <div style="margin-bottom:14px">
                    <div class="muted small" style="margin-bottom:8px"><?= e(date('l d M Y', strtotime($day))) ?></div>
                    <div class="row">
                        <?php foreach ($shows as $show): ?>
                            <a class="btn btn-soft btn-sm" href="<?= e(url('book/' . $show['showtime_id'])) ?>">
                                <?= e(date('H:i', strtotime((string) $show['start_time']))) ?>
                                <span class="muted small">&middot; <?= e($show['hall_name']) ?> &middot; <?= e(number_format((float) $show['base_price'], 0)) ?> EGP</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
