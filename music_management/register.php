<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['user_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone_number'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+(). -]{7,30}$/', $phone) || strlen($password) < 8) {
        $error = 'Enter a name, valid email, phone number, and password with at least 8 characters.';
    } else {
        try {
            $statement = $pdo->prepare('INSERT INTO users (user_name, email, phone_number, password_hash) VALUES (?, ?, ?, ?)');
            $statement->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            redirect('index.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'That email address is already registered.';
            } else {
                throw $exception;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account | Music Management System</title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"><script src="<?= e(url('assets/js/app.js')) ?>" defer></script></head>
<body class="auth-page"><main class="auth-card"><a class="brand auth-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark">♫</span><span>Sound<span class="brand-light">wave</span><small>Library Studio</small></span></a><p class="eyebrow">JOIN THE STUDIO</p><h1>Create your account</h1><p class="auth-intro">Set up your profile to start managing your library.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack" data-validate>
    <?= csrf_field() ?>
    <label>Your name<input name="user_name" required maxlength="120" autocomplete="name" value="<?= e($_POST['user_name'] ?? '') ?>"></label>
    <label>Email address<input type="email" name="email" required maxlength="254" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Phone number<input type="tel" name="phone_number" required minlength="7" maxlength="30" pattern="[0-9+(). -]{7,30}" autocomplete="tel" value="<?= e($_POST['phone_number'] ?? '') ?>"></label>
    <label>Password <span class="label-hint">8 characters minimum</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <button class="button button-primary button-wide" type="submit">Create account <span>→</span></button>
</form><p class="auth-switch">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p></main></body></html>
