<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid user ID is required.');
}
$statement = $pdo->prepare('SELECT user_id, user_name FROM users WHERE user_id = ?');
$statement->execute([$id]);
$user = $statement->fetch();
if (!$user) {
    http_response_code(404);
    exit('User not found.');
}
$statement = $pdo->prepare(
    'SELECT sp.play_id, sp.played_at, sp.play_time, s.song_name, al.album_name,
            CONCAT(a.first_name, " ", COALESCE(a.last_name, "")) AS artist_name
     FROM song_play sp INNER JOIN songs s ON s.song_id = sp.song_id
     INNER JOIN albums al ON al.album_id = s.album_id
     INNER JOIN artists a ON a.artist_id = al.artist_id
     WHERE sp.user_id = ? ORDER BY sp.played_at DESC LIMIT 500'
);
$statement->execute([$id]);
$history = $statement->fetchAll();
render_header($user['user_name'] . ' listening history');
?>
<section class="page-actions"><h2>Listening history for <?= e($user['user_name']) ?></h2><div class="toolbar"><a class="button button-secondary" href="<?= e(url('history/index.php?user_id=' . (int) $id)) ?>">← All history</a></div></section>
<section class="panel panel-table"><div class="table-wrap"><table><thead><tr><th>Song</th><th>Artist</th><th>Album</th><th>Listened</th><th>Played at</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($history as $row): ?><tr><td><strong><?= e($row['song_name']) ?></strong></td><td><?= e(trim($row['artist_name'])) ?></td><td><?= e($row['album_name']) ?></td><td><?= e(format_duration((int) $row['play_time'])) ?></td><td><?= e(date('M j, Y g:i a', strtotime($row['played_at']))) ?></td><td><div class="actions"><a class="button button-secondary button-small" href="<?= e(url('history/edit.php?id=' . (int) $row['play_id'])) ?>">Edit</a><form method="post" action="<?= e(url('history/delete.php?id=' . (int) $row['play_id'])) ?>" data-confirm="Delete this play record?"><?= csrf_field() ?><button class="button button-danger button-small" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="6" class="muted">No plays have been recorded for this user.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
