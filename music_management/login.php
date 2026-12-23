<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $pdo->prepare('SELECT user_id, user_name, password_hash FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['user_name'] = $user['user_name'];
        redirect('index.php');
    }
    $error = 'Email or password is incorrect.';
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in | Music Management System</title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"><script src="<?= e(url('assets/js/app.js')) ?>" defer></script></head>
<body class="auth-page"><main class="auth-card"><a class="brand auth-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark">♫</span><span>Sound<span class="brand-light">wave</span><small>Library Studio</small></span></a><p class="eyebrow">WELCOME BACK</p><h1>Sign in to your library</h1><p class="auth-intro">Your collection is ready when you are.</p>
<?php $flashMessage = take_flash(); if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack" data-validate>
    <?= csrf_field() ?>
    <label>Email address<input type="email" name="email" autocomplete="email" required maxlength="254"></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-primary button-wide" type="submit">Sign in <span>→</span></button>
</form><p class="auth-switch">New to the studio? <a href="<?= e(url('register.php')) ?>">Create an account</a></p></main></body></html>
