<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid playlist ID is required.');
}
$statement = $pdo->prepare('SELECT playlist_id, playlist_name FROM playlist WHERE playlist_id = ?');
$statement->execute([$id]);
$playlist = $statement->fetch();
if (!$playlist) {
    http_response_code(404);
    exit('Playlist not found.');
}
$statement = $pdo->prepare('SELECT s.song_id, s.song_name FROM songs s WHERE NOT EXISTS (SELECT 1 FROM playlist_songs ps WHERE ps.playlist_id = ? AND ps.song_id = s.song_id) ORDER BY s.song_name');
$statement->execute([$id]);
$songs = $statement->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selected = $_POST['song_ids'] ?? [];
    if (!is_array($selected)) {
        $error = 'Invalid song selection.';
    } else {
        $songIds = array_values(array_unique(array_filter(array_map('intval', $selected), static fn(int $songId): bool => $songId > 0)));
        if ($songIds) {
            $placeholders = implode(',', array_fill(0, count($songIds), '?'));
            $check = $pdo->prepare("SELECT COUNT(*) FROM songs WHERE song_id IN ({$placeholders})");
            $check->execute($songIds);
            if ((int) $check->fetchColumn() !== count($songIds)) {
                $error = 'One or more selected songs no longer exist.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare('INSERT IGNORE INTO playlist_songs (playlist_id, song_id) VALUES (?, ?)');
                    foreach ($songIds as $songId) {
                        $insert->execute([$id, $songId]);
                    }
                    $pdo->commit();
                    flash('success', count($songIds) . ' song(s) added to the playlist.');
                    redirect('playlists/view.php?id=' . $id);
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if ($exception->getCode() === '23000') {
                        $error = 'Songs could not be added because the playlist or a song no longer exists.';
                    } else {
                        throw $exception;
                    }
                }
            }
        } else {
            $error = 'Choose at least one song.';
        }
    }
}
render_header('Add songs');
?>
<section class="panel form-panel"><p class="form-note">Adding songs to <strong><?= e($playlist['playlist_name']) ?></strong>. Songs already in this playlist are not listed.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if (!$songs): ?><div class="empty-state"><span>♫</span><p>All catalog songs are already in this playlist, or the catalog is empty.</p></div><?php else: ?>
<form method="post"><?= csrf_field() ?><div class="checkbox-list"><?php foreach ($songs as $song): ?><label><input type="checkbox" name="song_ids[]" value="<?= (int) $song['song_id'] ?>"><?= e($song['song_name']) ?></label><?php endforeach; ?></div><div class="form-actions"><button class="button button-primary" type="submit">Add selected songs</button><a class="button button-secondary" href="<?= e(url('playlists/view.php?id=' . (int) $id)) ?>">Cancel</a></div></form>
<?php endif; ?></section>
<?php render_footer(); ?>
