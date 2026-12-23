<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the playlist form to remove a song.');
}
verify_csrf();
$playlistId = filter_var($_POST['playlist_id'] ?? null, FILTER_VALIDATE_INT);
$songId = filter_var($_POST['song_id'] ?? null, FILTER_VALIDATE_INT);
if (!$playlistId || !$songId || $playlistId < 1 || $songId < 1) {
    http_response_code(400);
    exit('Valid playlist and song IDs are required.');
}
$statement = $pdo->prepare('DELETE FROM playlist_songs WHERE playlist_id = ? AND song_id = ?');
$statement->execute([$playlistId, $songId]);
flash('success', $statement->rowCount() ? 'Song removed from playlist.' : 'Song was not in that playlist.');
redirect('playlists/view.php?id=' . $playlistId);
