<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
<header class="site-header">
  <div class="container nav-inner">
    <a class="brand" href="<?= e(route_url('home')) ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
      </span>
      <span class="brand-text">
        <strong>Green Hill</strong>
        <span>Taman Si Bolang</span>
      </span>
    </a>

    <nav class="nav-links" aria-label="Navigasi Utama">
      <a class="nav-link <?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>" href="<?= e(route_url('home')) ?>">Beranda</a>
      <a class="nav-link <?= ($activeNav ?? '') === 'catalog' ? 'active' : '' ?>" href="<?= e(route_url('catalog')) ?>">Katalog Unit</a>
      <a class="nav-link <?= ($activeNav ?? '') === 'calculator' ? 'active' : '' ?>" href="<?= e(route_url('calculator')) ?>">Kalkulator KPR</a>
      <a class="nav-link" href="<?= e(route_url('home')) ?>#alur-pembelian">Alur Beli</a>
      <a class="nav-link" href="<?= e(route_url('home')) ?>#fasilitas">Fasilitas</a>
      <a class="nav-link" href="<?= e(route_url('home')) ?>#faq">FAQ</a>
    </nav>

    <div class="nav-actions">
      <?php if (is_logged_in()):
        $dashRoute = match ($user['role'] ?? '') {
          'admin' => 'admin_dashboard',
          'sales' => 'sales_dashboard',
          default => 'customer_dashboard',
        };
      ?>
        <a class="btn btn-primary btn-sm" href="<?= e(route_url($dashRoute)) ?>">Dashboard <?= e(ucfirst($user['role'])) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(route_url('logout')) ?>">Keluar</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(route_url('login')) ?>">Masuk</a>
        <a class="btn btn-primary btn-sm" href="<?= e(route_url('register')) ?>">Daftar</a>
      <?php endif; ?>
    </div>

    <button class="nav-toggle" type="button" data-nav-toggle aria-label="Buka Menu">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
  </div>
</header>

<?php if (!empty($flash)): ?>
  <div class="flash-container">
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
      <span><?= e($flash['message']) ?></span>
      <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
    </div>
  </div>
<?php endif; ?>

<main>
