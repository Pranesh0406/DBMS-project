<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$users = $pdo->query('SELECT user_id, user_name FROM users ORDER BY user_name')->fetchAll();
$userId = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
$userId = $userId && $userId > 0 ? $userId : null;
$historySql = 'SELECT sp.play_id, sp.played_at, sp.play_time, u.user_id, u.user_name,
                      s.song_name, al.album_name,
                      CONCAT(a.first_name, " ", COALESCE(a.last_name, "")) AS artist_name
               FROM song_play sp INNER JOIN users u ON u.user_id = sp.user_id
               INNER JOIN songs s ON s.song_id = sp.song_id
               INNER JOIN albums al ON al.album_id = s.album_id
               INNER JOIN artists a ON a.artist_id = al.artist_id';
if ($userId !== null) {
    $statement = $pdo->prepare($historySql . ' WHERE u.user_id = ? ORDER BY sp.played_at DESC LIMIT 100');
    $statement->execute([$userId]);
    $history = $statement->fetchAll();
} else {
    $history = $pdo->query($historySql . ' ORDER BY sp.played_at DESC LIMIT 100')->fetchAll();
}
$frequent = $pdo->query(
    'SELECT s.song_id, s.song_name, COUNT(sp.play_id) AS play_count,
            SUM(sp.play_time) AS listening_seconds,
            CONCAT(a.first_name, " ", COALESCE(a.last_name, "")) AS artist_name
     FROM song_play sp INNER JOIN songs s ON s.song_id = sp.song_id
     INNER JOIN albums al ON al.album_id = s.album_id
     INNER JOIN artists a ON a.artist_id = al.artist_id
     GROUP BY s.song_id, s.song_name, a.first_name, a.last_name
     HAVING COUNT(sp.play_id) > 0
     ORDER BY play_count DESC, listening_seconds DESC LIMIT 10'
)->fetchAll();
render_header('Play history');
?>
<section class="page-actions"><h2>Recent listening activity</h2><div class="toolbar">
    <form class="search-form" method="get" action="<?= e(url('history/index.php')) ?>"><select name="user_id" aria-label="Filter by user"><option value="">All listeners</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['user_id'] ?>" <?= $userId === (int) $user['user_id'] ? 'selected' : '' ?>><?= e($user['user_name']) ?></option><?php endforeach; ?></select><button class="button button-secondary" type="submit">Filter</button></form>
    <a class="button button-primary" href="<?= e(url('history/play.php')) ?>">＋ Record a play</a>
</div></section>
<section class="panel panel-table"><div class="table-wrap"><table><thead><tr><th>Track</th><th>Listener</th><th>Album</th><th>Listened</th><th>Played at</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($history as $row): ?><tr><td><strong><?= e($row['song_name']) ?></strong><small><?= e(trim($row['artist_name'])) ?></small></td><td><?= e($row['user_name']) ?></td><td><?= e($row['album_name']) ?></td><td><?= e(format_duration((int) $row['play_time'])) ?></td><td><?= e(date('M j, Y g:i a', strtotime($row['played_at']))) ?></td><td><div class="actions"><a class="text-link" href="<?= e(url('history/view.php?id=' . (int) $row['user_id'])) ?>">User</a><a class="button button-secondary button-small" href="<?= e(url('history/edit.php?id=' . (int) $row['play_id'])) ?>">Edit</a><form method="post" action="<?= e(url('history/delete.php?id=' . (int) $row['play_id'])) ?>" data-confirm="Delete this play record?"><?= csrf_field() ?><button class="button button-danger button-small" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="6" class="muted">No listening activity recorded<?= $userId ? ' for this user' : '' ?>.</td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="panel panel-table" style="margin-top:16px"><div class="section-heading"><div><p class="eyebrow">TOP OF THE CHARTS</p><h2>Most played songs</h2></div></div><div class="table-wrap"><table><thead><tr><th>Song</th><th>Artist</th><th>Plays</th><th>Total listening</th></tr></thead><tbody>
<?php foreach ($frequent as $row): ?><tr><td><strong><?= e($row['song_name']) ?></strong></td><td><?= e(trim($row['artist_name'])) ?></td><td><?= number_format((int) $row['play_count']) ?></td><td><?= e(format_duration((int) $row['listening_seconds'])) ?></td></tr><?php endforeach; ?>
<?php if (!$frequent): ?><tr><td colspan="4" class="muted">Rankings appear after plays have been recorded.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
