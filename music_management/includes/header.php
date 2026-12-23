<?php
$flashMessage = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Music Management System</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow">MUSIC MANAGEMENT SYSTEM</p>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="user-chip"><span class="user-dot"></span><?= e(current_user_name()) ?></div>
        </header>
        <?php if ($flashMessage): ?>
            <div class="alert alert-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
        <?php endif; ?>
