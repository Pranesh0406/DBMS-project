<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid play ID is required.');
}
$statement = $pdo->prepare('SELECT play_id, user_id, song_id, played_at, play_time FROM song_play WHERE play_id = ?');
$statement->execute([$id]);
$play = $statement->fetch();
if (!$play) {
    http_response_code(404);
    exit('Play record not found.');
}
$users = $pdo->query('SELECT user_id, user_name FROM users ORDER BY user_name')->fetchAll();
$songs = $pdo->query('SELECT song_id, song_name FROM songs ORDER BY song_name')->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $songId = filter_var($_POST['song_id'] ?? null, FILTER_VALIDATE_INT);
    $playTime = filter_var($_POST['play_time'] ?? null, FILTER_VALIDATE_INT);
    $playedAtInput = trim((string) ($_POST['played_at'] ?? ''));
    $playedAt = DateTime::createFromFormat('Y-m-d\TH:i', $playedAtInput);
    if (!$userId || !$songId || $playTime === false || $playTime === null || $playTime < 0 || $playTime > 86400 || !$playedAt || $playedAt->format('Y-m-d\TH:i') !== $playedAtInput) {
        $error = 'Choose a user and song, enter a valid played date/time, and set listening time from 0 to 86400 seconds.';
    } else {
        $check = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE user_id = ?) + (SELECT COUNT(*) FROM songs WHERE song_id = ?)');
        $check->execute([$userId, $songId]);
        if ((int) $check->fetchColumn() !== 2) {
            $error = 'The selected user or song no longer exists.';
        } else {
            $update = $pdo->prepare('UPDATE song_play SET user_id = ?, song_id = ?, played_at = ?, play_time = ? WHERE play_id = ?');
            $update->execute([$userId, $songId, $playedAt->format('Y-m-d H:i:s'), $playTime, $id]);
            flash('success', 'Play record updated.');
            redirect('history/index.php');
        }
    }
}
$playedAtValue = $_POST['played_at'] ?? date('Y-m-d\TH:i', strtotime($play['played_at']));
render_header('Edit play record');
?>
<section class="panel form-panel"><?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><div class="form-grid">
    <label>User<select name="user_id" required><option value="">Select a listener</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['user_id'] ?>" <?= (string) ($_POST['user_id'] ?? $play['user_id']) === (string) $user['user_id'] ? 'selected' : '' ?>><?= e($user['user_name']) ?></option><?php endforeach; ?></select></label>
    <label>Song<select name="song_id" required><option value="">Select a song</option><?php foreach ($songs as $song): ?><option value="<?= (int) $song['song_id'] ?>" <?= (string) ($_POST['song_id'] ?? $play['song_id']) === (string) $song['song_id'] ? 'selected' : '' ?>><?= e($song['song_name']) ?></option><?php endforeach; ?></select></label>
    <label>Played at<input type="datetime-local" name="played_at" required value="<?= e($playedAtValue) ?>"></label>
    <label>Listening time (seconds)<input type="number" name="play_time" min="0" max="86400" required value="<?= e($_POST['play_time'] ?? $play['play_time']) ?>"></label>
</div><div class="form-actions"><button class="button button-primary" type="submit">Save changes</button><a class="button button-secondary" href="<?= e(url('history/index.php')) ?>">Cancel</a></div></form></section>
<?php render_footer(); ?>
