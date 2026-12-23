<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$users = $pdo->query('SELECT user_id, user_name FROM users ORDER BY user_name')->fetchAll();
$songs = $pdo->query('SELECT song_id, song_name FROM songs ORDER BY song_name')->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $songId = filter_var($_POST['song_id'] ?? null, FILTER_VALIDATE_INT);
    $playTime = filter_var($_POST['play_time'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId || !$songId || $playTime === false || $playTime === null || $playTime < 0 || $playTime > 86400) {
        $error = 'Choose a user and song, and enter a listening time from 0 to 86400 seconds.';
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO song_play (user_id, song_id, played_at, play_time)
             SELECT ?, ?, CURRENT_TIMESTAMP, ? FROM users u CROSS JOIN songs s
             WHERE u.user_id = ? AND s.song_id = ?'
        );
        $statement->execute([$userId, $songId, $playTime, $userId, $songId]);
        if ($statement->rowCount() !== 1) {
            $error = 'The selected user or song no longer exists.';
        } else {
            flash('success', 'Listening play recorded.');
            redirect('history/index.php');
        }
    }
}
render_header('Record a play');
?>
<section class="panel form-panel"><p class="form-note">There are no audio files in the catalog; this form records a listening event for the selected user and song.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><div class="form-grid">
    <label>User<select name="user_id" required><option value="">Select a listener</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['user_id'] ?>" <?= (string) ($_POST['user_id'] ?? '') === (string) $user['user_id'] ? 'selected' : '' ?>><?= e($user['user_name']) ?></option><?php endforeach; ?></select></label>
    <label>Song<select name="song_id" required><option value="">Select a song</option><?php foreach ($songs as $song): ?><option value="<?= (int) $song['song_id'] ?>" <?= (string) ($_POST['song_id'] ?? '') === (string) $song['song_id'] ? 'selected' : '' ?>><?= e($song['song_name']) ?></option><?php endforeach; ?></select></label>
    <label>Listening time (seconds)<input type="number" name="play_time" min="0" max="86400" required value="<?= e($_POST['play_time'] ?? '0') ?>"></label>
</div><div class="form-actions"><button class="button button-primary" type="submit">Record play</button><a class="button button-secondary" href="<?= e(url('history/index.php')) ?>">Cancel</a></div></form></section>
<?php render_footer(); ?>
