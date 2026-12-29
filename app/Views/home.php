<?php /** @var array<int,array<string,mixed>> $movies */ ?>
<section class="hero">
    <h1>Book your seat before someone else does.</h1>
    <p>Live seat maps for every hall, seats held for 10 minutes while you pay, and a QR ticket on your phone.</p>
</section>

<form class="panel panel-tight" method="get" action="<?= e(url('movies')) ?>" style="margin-bottom:26px">
    <div class="filters">
        <div>
            <label for="q">Search by title</label>
            <input id="q" type="search" name="q" placeholder="Movie title" value="<?= e($filters['q'] ?? '') ?>">
        </div>
        <div>
            <label for="genre">Genre</label>
            <select id="genre" name="genre" data-autosubmit>
                <option value="">All</option>
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= e($genre) ?>" <?= (isset($filters['genre']) && $filters['genre'] === $genre) ? 'selected' : '' ?>><?= e($genre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="language">Language</label>
            <select id="language" name="language" data-autosubmit>
                <option value="">All</option>
                <?php foreach ($languages as $language): ?>
                    <option value="<?= e($language) ?>" <?= (isset($filters['language']) && $filters['language'] === $language) ? 'selected' : '' ?>><?= e($language) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="branch">Branch</label>
            <select id="branch" name="branch" data-autosubmit>
                <option value="">All</option>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['branch_id'] ?>" <?= (isset($filters['branch']) && (string) $filters['branch'] === (string) $branch['branch_id']) ? 'selected' : '' ?>><?= e($branch['name']) ?> (<?= e($branch['city']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="date">Date</label>
            <input id="date" type="date" name="date" value="<?= e($filters['date'] ?? '') ?>">
        </div>
        <div>
            <button class="btn" type="submit">Search</button>
        </div>
    </div>
    <?php if ($hasFilters): ?>
        <p class="small muted" style="margin:10px 0 0">Filters applied. <a href="<?= e(url('movies')) ?>">Clear all</a></p>
    <?php endif; ?>
</form>

<div class="spread" style="margin-bottom:14px">
    <h2 style="margin:0;font-size:19px">Now showing</h2>
    <span class="muted small"><?= count($movies) ?> movie(s)</span>
</div>

<?php if ($movies === []): ?>
    <div class="empty">
        <strong>No movies match your search.</strong><br>
        <span class="small">Try a different title, genre, branch or date, or clear the filters.</span>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($movies as $movie): ?>
            <article class="movie-card">
                <a href="<?= e(url('movie/' . $movie['movie_id'])) ?>">
                    <img class="poster" src="<?= e(media($movie['poster_url'] ?? '')) ?>" alt="<?= e($movie['title']) ?> poster">
                </a>
                <div class="movie-body">
                    <a class="movie-title" href="<?= e(url('movie/' . $movie['movie_id'])) ?>"><?= e($movie['title']) ?></a>
                    <div class="movie-meta">
                        <span><?= (int) $movie['duration'] ?> min</span>
                        <span>&middot;</span>
                        <span><?= e($movie['language']) ?></span>
                        <span>&middot;</span>
                        <span><?= e($movie['age_rating']) ?></span>
                    </div>
                    <div class="movie-meta muted small"><?= e($movie['genres'] ?: 'No genre set') ?></div>
                    <div class="movie-meta small">
                        <?php if ((int) $movie['show_count'] > 0): ?>
                            <span style="color:var(--ok)"><?= (int) $movie['show_count'] ?> upcoming show(s)</span>
                        <?php else: ?>
                            <span>No showtimes yet</span>
                        <?php endif; ?>
                    </div>
                    <a class="btn btn-soft btn-sm" href="<?= e(url('movie/' . $movie['movie_id'])) ?>">View showtimes</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="spread" style="margin:34px 0 14px">
    <h2 style="margin:0;font-size:19px">Coming soon</h2>
    <span class="muted small">Tickets open closer to the release date</span>
</div>
<div class="grid grid-3">
    <?php foreach ($comingSoon as $movie): ?>
        <article class="movie-card">
            <a href="<?= e(url('movie/' . $movie['movie_id'])) ?>">
                <img class="poster" src="<?= e(media($movie['poster_url'] ?? '')) ?>" alt="<?= e($movie['title']) ?> poster">
            </a>
            <div class="movie-body">
                <a class="movie-title" href="<?= e(url('movie/' . $movie['movie_id'])) ?>"><?= e($movie['title']) ?></a>
                <div class="movie-meta"><span><?= e($movie['language']) ?></span><span>&middot;</span><span><?= e($movie['age_rating']) ?></span></div>
                <div class="movie-meta muted small"><?= e($movie['genres'] ?: '') ?></div>
                <span class="badge badge-info" style="align-self:flex-start">Coming soon</span>
            </div>
        </article>
    <?php endforeach; ?>
</div>
