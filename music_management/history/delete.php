<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the play history form to delete a record.');
}
verify_csrf();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('A valid play ID is required.');
}
$statement = $pdo->prepare('DELETE FROM song_play WHERE play_id = ?');
$statement->execute([$id]);
flash('success', $statement->rowCount() ? 'Play record deleted.' : 'Play record was already removed.');
redirect('history/index.php');
