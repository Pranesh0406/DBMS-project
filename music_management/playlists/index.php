<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_auth();
$playlists = $pdo->query(
    'SELECT p.playlist_id, p.playlist_name, p.created_date, u.user_name, COUNT(ps.song_id) AS song_count
     FROM playlist p INNER JOIN users u ON u.user_id = p.user_id
     LEFT JOIN playlist_songs ps ON ps.playlist_id = p.playlist_id
     GROUP BY p.playlist_id, p.playlist_name, p.created_date, u.user_name
     ORDER BY p.created_date DESC, p.playlist_id DESC'
)->fetchAll();
render_header('Playlists');
?>
<section class="page-actions"><h2><?= number_format(count($playlists)) ?> playlists</h2><div class="toolbar"><a class="button button-primary" href="<?= e(url('playlists/create.php')) ?>">＋ Create playlist</a></div></section>
<section class="panel panel-table"><div class="table-wrap"><table><thead><tr><th>Playlist</th><th>Owner</th><th>Songs</th><th>Created</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($playlists as $playlist): ?><tr>
    <td><strong><?= e($playlist['playlist_name']) ?></strong></td><td><?= e($playlist['user_name']) ?></td><td><?= (int) $playlist['song_count'] ?></td><td><?= e($playlist['created_date']) ?></td>
    <td><div class="actions"><a class="button button-secondary button-small" href="<?= e(url('playlists/view.php?id=' . (int) $playlist['playlist_id'])) ?>">Open</a><a class="button button-secondary button-small" href="<?= e(url('playlists/edit.php?id=' . (int) $playlist['playlist_id'])) ?>">Edit</a><a class="button button-secondary button-small" href="<?= e(url('playlists/add_songs.php?id=' . (int) $playlist['playlist_id'])) ?>">Add songs</a><form method="post" action="<?= e(url('playlists/delete.php?id=' . (int) $playlist['playlist_id'])) ?>" data-confirm="Delete this playlist? Its song links will also be deleted."><?= csrf_field() ?><button class="button button-danger button-small" type="submit">Delete</button></form></div></td>
</tr><?php endforeach; ?>
<?php if (!$playlists): ?><tr><td colspan="5" class="muted">No playlists yet. Create one to start curating.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
