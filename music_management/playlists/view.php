<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid playlist ID is required.');
}
$statement = $pdo->prepare('SELECT p.playlist_id, p.playlist_name, p.created_date, u.user_name FROM playlist p INNER JOIN users u ON u.user_id = p.user_id WHERE p.playlist_id = ?');
$statement->execute([$id]);
$playlist = $statement->fetch();
if (!$playlist) {
    http_response_code(404);
    exit('Playlist not found.');
}
$statement = $pdo->prepare(
    'SELECT s.song_id, s.song_name, s.genre, s.duration, al.album_name,
            CONCAT(a.first_name, " ", COALESCE(a.last_name, "")) AS artist_name
     FROM playlist_songs ps INNER JOIN songs s ON s.song_id = ps.song_id
     INNER JOIN albums al ON al.album_id = s.album_id
     INNER JOIN artists a ON a.artist_id = al.artist_id
     WHERE ps.playlist_id = ? ORDER BY s.song_name'
);
$statement->execute([$id]);
$songs = $statement->fetchAll();
render_header($playlist['playlist_name']);
?>
<section class="page-actions"><h2><?= e($playlist['user_name']) ?> <span class="muted">· Created <?= e($playlist['created_date']) ?></span></h2><div class="toolbar"><a class="button button-secondary" href="<?= e(url('playlists/index.php')) ?>">← Playlists</a><a class="button button-secondary" href="<?= e(url('playlists/edit.php?id=' . (int) $id)) ?>">Edit playlist</a><a class="button button-primary" href="<?= e(url('playlists/add_songs.php?id=' . (int) $id)) ?>">＋ Add songs</a></div></section>
<section class="panel panel-table"><div class="table-wrap"><table><thead><tr><th>Song</th><th>Artist</th><th>Album</th><th>Genre</th><th>Duration</th><th>Action</th></tr></thead><tbody>
<?php foreach ($songs as $song): ?><tr><td><strong><?= e($song['song_name']) ?></strong></td><td><?= e(trim($song['artist_name'])) ?></td><td><?= e($song['album_name']) ?></td><td><?= e($song['genre']) ?></td><td><?= e(format_duration((int) $song['duration'])) ?></td><td><form method="post" action="<?= e(url('playlists/remove_song.php')) ?>" data-confirm="Remove this song from the playlist?"><?= csrf_field() ?><input type="hidden" name="playlist_id" value="<?= (int) $id ?>"><input type="hidden" name="song_id" value="<?= (int) $song['song_id'] ?>"><button class="button button-danger button-small" type="submit">Remove</button></form></td></tr><?php endforeach; ?>
<?php if (!$songs): ?><tr><td colspan="6" class="muted">This playlist is empty. Add songs from your catalog.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
