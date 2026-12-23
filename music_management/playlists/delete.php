<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the playlist form to delete a playlist.');
}
verify_csrf();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid playlist ID is required.');
}
$statement = $pdo->prepare('DELETE FROM playlist WHERE playlist_id = ?');
$statement->execute([$id]);
flash('success', $statement->rowCount() ? 'Playlist deleted.' : 'Playlist was already removed.');
redirect('playlists/index.php');
