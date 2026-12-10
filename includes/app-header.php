<?php
$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'PanganKoe';
$activeNav = isset($activeNav) && is_string($activeNav) ? $activeNav : '';
$flash = consumeFlash();
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2a8232">
    <title><?= e($pageTitle) ?> | PanganKoe</title>
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="app.css">
    <?php if ($activeNav === 'laporan'): ?><link rel="stylesheet" href="laporan-gizi.css"><?php endif; ?>
    <link rel="icon" type="image/png" href="Green P Vegetable Bowl Logo.png">
  </head>
  <body>
    <header class="site-header">
      <div class="header-inner container">
        <a class="brand" href="beranda.php" aria-label="PanganKoe, ke beranda">
          <img class="brand-logo" src="Green P Vegetable Bowl Logo.png" alt="" width="46" height="46">
          <span class="title1">Pangan</span><span class="title2">Koe</span>
        </a>
        <?php if (currentUserId() !== null): ?>
          <nav class="navbar1 app-navbar" aria-label="Menu utama">
            <a href="beranda.php" <?= $activeNav === 'beranda' ? 'aria-current="page"' : '' ?>>Beranda</a>
            <a href="planner.php" <?= $activeNav === 'planner' ? 'aria-current="page"' : '' ?>>Rencana</a>
            <a href="laporan-gizi.php" <?= $activeNav === 'laporan' ? 'aria-current="page"' : '' ?>>Laporan</a>
            <a href="chat.php" <?= $activeNav === 'chat' ? 'aria-current="page"' : '' ?>>Chat Gizi</a>
            <a href="keluarga.php" <?= $activeNav === 'keluarga' ? 'aria-current="page"' : '' ?>>Keluarga</a>
            <form class="logout-form" action="logout.php" method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <button type="submit">Keluar</button>
            </form>
          </nav>
        <?php else: ?>
          <nav class="navbar1 app-navbar" aria-label="Menu akun">
            <a href="home.html">Beranda</a>
            <a href="auth.php?mode=login">Masuk</a>
            <a href="auth.php?mode=register">Daftar</a>
          </nav>
        <?php endif; ?>
      </div>
    </header>
    <main class="app-main container">
      <?php if ($flash !== null): ?>
        <div class="flash flash-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
          <?= e((string) ($flash['message'] ?? '')) ?>
        </div>
      <?php endif; ?>
