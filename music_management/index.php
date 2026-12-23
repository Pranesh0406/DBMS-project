<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_auth();

$counts = [];
foreach (['artists' => 'artists', 'albums' => 'albums', 'songs' => 'songs', 'users' => 'users', 'playlists' => 'playlist'] as $label => $table) {
    $counts[$label] = (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
}

$recent = $pdo->query(
    'SELECT sp.played_at, sp.play_time, u.user_name, s.song_name,
            CONCAT(a.first_name, " ", COALESCE(a.last_name, "")) AS artist_name
     FROM song_play sp
     INNER JOIN users u ON u.user_id = sp.user_id
     INNER JOIN songs s ON s.song_id = sp.song_id
     INNER JOIN albums al ON al.album_id = s.album_id
     INNER JOIN artists a ON a.artist_id = al.artist_id
     ORDER BY sp.played_at DESC LIMIT 5'
)->fetchAll();

render_header('Dashboard');
?>
<section class="welcome-banner">
    <div><p class="eyebrow">YOUR LIBRARY AT A GLANCE</p><h2>Every track has a story.</h2><p>Keep your music catalog, playlists and listening history in tune.</p></div>
    <div class="soundwave" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
</section>
<section class="stat-grid" aria-label="Library statistics">
    <?php
    $statInfo = [
        'artists' => ['Artists', '◉', 'stat-purple'],
        'albums' => ['Albums', '▣', 'stat-blue'],
        'songs' => ['Songs', '♫', 'stat-pink'],
        'users' => ['Users', '♙', 'stat-cyan'],
        'playlists' => ['Playlists', '☷', 'stat-orange'],
    ];
    foreach ($statInfo as $key => [$label, $icon, $color]):
    ?>
        <article class="stat-card">
            <div class="stat-icon <?= e($color) ?>"><?= e($icon) ?></div>
            <p><?= e($label) ?></p><strong><?= number_format($counts[$key]) ?></strong>
        </article>
    <?php endforeach; ?>
</section>
<section class="content-grid">
    <article class="panel">
        <div class="section-heading"><div><p class="eyebrow">LISTENING ACTIVITY</p><h2>Recently played</h2></div><a class="text-link" href="<?= e(url('history/index.php')) ?>">Full history →</a></div>
        <?php if (!$recent): ?><div class="empty-state"><span>♫</span><p>No listening history yet. Visit Song play to record a play.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Track</th><th>Listener</th><th>Played</th></tr></thead><tbody>
            <?php foreach ($recent as $row): ?>
                <tr><td><strong><?= e($row['song_name']) ?></strong><small><?= e(trim($row['artist_name'])) ?></small></td><td><?= e($row['user_name']) ?></td><td><?= e(date('M j, g:i a', strtotime($row['played_at']))) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </article>
    <article class="panel quick-panel"><p class="eyebrow">QUICK ACTIONS</p><h2>Build your collection</h2>
        <a class="quick-link" href="<?= e(url('artists/add.php')) ?>"><span class="quick-icon">＋</span><span><strong>Add an artist</strong><small>Grow your music catalog</small></span><b>→</b></a>
        <a class="quick-link" href="<?= e(url('albums/add.php')) ?>"><span class="quick-icon">＋</span><span><strong>Add an album</strong><small>Organize a new release</small></span><b>→</b></a>
        <a class="quick-link" href="<?= e(url('playlists/create.php')) ?>"><span class="quick-icon">＋</span><span><strong>Create a playlist</strong><small>Curate a listening session</small></span><b>→</b></a>
    </article>
</section>
<?php render_footer(); ?>
