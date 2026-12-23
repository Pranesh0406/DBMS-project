<aside class="sidebar">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <span class="brand-mark">♫</span>
        <span>Sound<span class="brand-light">wave</span><small>Library Studio</small></span>
    </a>
    <nav class="side-nav" aria-label="Main navigation">
        <span class="nav-label">WORKSPACE</span>
        <a href="<?= e(url('index.php')) ?>"><span>⌂</span> Dashboard</a>
        <a href="<?= e(url('artists/index.php')) ?>"><span>◉</span> Artists</a>
        <a href="<?= e(url('albums/index.php')) ?>"><span>▣</span> Albums</a>
        <a href="<?= e(url('songs/index.php')) ?>"><span>♫</span> Songs</a>
        <a href="<?= e(url('users/index.php')) ?>"><span>♙</span> Users</a>
        <a href="<?= e(url('playlists/index.php')) ?>"><span>☷</span> Playlists</a>
        <a href="<?= e(url('history/index.php')) ?>"><span>◷</span> Play history</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-note"><strong>Your music, in order.</strong><p>Manage your catalog and listening data in one place.</p></div>
        <a class="signout-link" href="<?= e(url('logout.php')) ?>">↗ Sign out</a>
    </div>
</aside>
