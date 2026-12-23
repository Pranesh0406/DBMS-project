<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$users = $pdo->query('SELECT user_id, user_name, email FROM users ORDER BY user_name')->fetchAll();
$songs = $pdo->query('SELECT song_id, song_name FROM songs ORDER BY song_name')->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['playlist_name'] ?? ''));
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $songIds = $_POST['song_ids'] ?? [];
    if ($name === '' || strlen($name) > 120 || !$userId || !is_array($songIds)) {
        $error = 'Enter a playlist name and select a valid user.';
    } else {
        $validUser = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id = ?');
        $validUser->execute([$userId]);
        $validSongs = array_values(array_unique(array_filter(array_map('intval', $songIds), static fn(int $songId): bool => $songId > 0)));
        $existing = 0;
        if ($validSongs) {
            $placeholders = implode(',', array_fill(0, count($validSongs), '?'));
            $songCheck = $pdo->prepare("SELECT COUNT(*) FROM songs WHERE song_id IN ({$placeholders})");
            $songCheck->execute($validSongs);
            $existing = (int) $songCheck->fetchColumn();
        }
        if (!(int) $validUser->fetchColumn()) {
            $error = 'Select a registered user.';
        } elseif ($existing !== count($validSongs)) {
            $error = 'One or more selected songs could not be found.';
        } else {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare('INSERT INTO playlist (user_id, playlist_name) VALUES (?, ?)');
                $insert->execute([$userId, $name]);
                $playlistId = (int) $pdo->lastInsertId();
                $addSong = $pdo->prepare('INSERT INTO playlist_songs (playlist_id, song_id) VALUES (?, ?)');
                foreach ($validSongs as $songId) {
                    $addSong->execute([$playlistId, $songId]);
                }
                $pdo->commit();
                flash('success', 'Playlist created with ' . count($validSongs) . ' songs.');
                redirect('playlists/index.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    $error = 'Playlist could not be created because the user or a song no longer exists.';
                } else {
                    throw $exception;
                }
            }
        }
    }
}
render_header('Create playlist');
?>
<section class="panel form-panel"><p class="form-note">Choose an owner and optionally add songs now. You can add or remove songs later.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><div class="form-grid">
    <label>Playlist name<input name="playlist_name" required maxlength="120" value="<?= e($_POST['playlist_name'] ?? '') ?>"></label>
    <label>Playlist owner<select name="user_id" required><option value="">Select a user</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['user_id'] ?>" <?= (string) ($_POST['user_id'] ?? '') === (string) $user['user_id'] ? 'selected' : '' ?>><?= e($user['user_name'] . ' · ' . $user['email']) ?></option><?php endforeach; ?></select></label>
    <div class="full"><label>Songs (optional)</label><div class="checkbox-list"><?php foreach ($songs as $song): ?><label><input type="checkbox" name="song_ids[]" value="<?= (int) $song['song_id'] ?>" <?= in_array((string) $song['song_id'], (array) ($_POST['song_ids'] ?? []), true) ? 'checked' : '' ?>><?= e($song['song_name']) ?></label><?php endforeach; ?><?php if (!$songs): ?><span class="muted">Add songs to the catalog first.</span><?php endif; ?></div></div>
</div><div class="form-actions"><button class="button button-primary" type="submit">Create playlist</button><a class="button button-secondary" href="<?= e(url('playlists/index.php')) ?>">Cancel</a></div></form></section>
<?php render_footer(); ?>
