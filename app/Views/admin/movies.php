<div class="spread" style="margin-bottom:18px">
    <h1 style="margin:0;font-size:24px">Movies</h1>
    <a class="btn" href="<?= e(url('admin/movies/new')) ?>">New movie</a>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <tr><th>Title</th><th>Genres</th><th>Duration</th><th>Language</th><th>Rating</th><th>Status</th><th>Future shows</th><th></th></tr>
            <?php foreach ($movies as $movie): ?>
                <tr>
                    <td><strong><?= e($movie['title']) ?></strong></td>
                    <td class="small muted"><?= e($movie['genres'] ?? '') ?></td>
                    <td><?= (int) $movie['duration'] ?> min</td>
                    <td><?= e($movie['language']) ?></td>
                    <td><?= e($movie['age_rating']) ?></td>
                    <td><?= status_badge((string) $movie['status']) ?></td>
                    <td><?= (int) $movie['future_shows'] ?></td>
                    <td class="row">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/movies/' . $movie['movie_id'] . '/edit')) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/movies/' . $movie['movie_id'] . '/delete')) ?>" data-confirm="Delete this movie?">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
