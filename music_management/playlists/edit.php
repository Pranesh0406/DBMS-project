<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid playlist ID is required.');
}
$statement = $pdo->prepare('SELECT playlist_id, user_id, playlist_name FROM playlist WHERE playlist_id = ?');
$statement->execute([$id]);
$playlist = $statement->fetch();
if (!$playlist) {
    http_response_code(404);
    exit('Playlist not found.');
}
$users = $pdo->query('SELECT user_id, user_name, email FROM users ORDER BY user_name')->fetchAll();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['playlist_name'] ?? ''));
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($name === '' || strlen($name) > 120 || !$userId) {
        $error = 'Enter a playlist name and select a user.';
    } else {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id = ?');
        $check->execute([$userId]);
        if (!(int) $check->fetchColumn()) {
            $error = 'Select a registered user.';
        } else {
            $update = $pdo->prepare('UPDATE playlist SET user_id = ?, playlist_name = ? WHERE playlist_id = ?');
            $update->execute([$userId, $name, $id]);
            flash('success', 'Playlist updated.');
            redirect('playlists/view.php?id=' . $id);
        }
    }
}
render_header('Edit playlist');
?>
<section class="panel form-panel"><?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" data-validate><?= csrf_field() ?><div class="form-grid">
    <label>Playlist name<input name="playlist_name" required maxlength="120" value="<?= e($_POST['playlist_name'] ?? $playlist['playlist_name']) ?>"></label>
    <label>Playlist owner<select name="user_id" required><option value="">Select a user</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['user_id'] ?>" <?= (string) ($_POST['user_id'] ?? $playlist['user_id']) === (string) $user['user_id'] ? 'selected' : '' ?>><?= e($user['user_name'] . ' · ' . $user['email']) ?></option><?php endforeach; ?></select></label>
</div><div class="form-actions"><button class="button button-primary" type="submit">Save changes</button><a class="button button-secondary" href="<?= e(url('playlists/view.php?id=' . (int) $id)) ?>">Cancel</a></div></form></section>
<?php render_footer(); ?>
