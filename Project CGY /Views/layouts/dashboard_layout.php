<?php
$role = $user['role'] ?? 'customer';
$activeMenu = $activeMenu ?? 'dashboard';
$roleLabel = match ($role) {
  'admin' => 'Admin Developer',
  'sales' => 'Sales / Agen Properti',
  default => 'Calon Pembeli',
};
$menus = match ($role) {
  'admin' => [
    ['key' => 'dashboard',    'label' => 'Ringkasan KPI',       'route' => 'admin_dashboard'],
    ['key' => 'bookings',     'label' => 'Semua Booking',       'route' => 'admin_bookings'],
    ['key' => 'transactions', 'label' => 'Transaksi & DP',      'route' => 'admin_transactions'],
    ['key' => 'units',        'label' => 'Kavling / Unit',      'route' => 'admin_units'],
    ['key' => 'clusters',     'label' => 'Cluster Kawasan',     'route' => 'admin_clusters'],
    ['key' => 'surveys',      'label' => 'Jadwal Survei',       'route' => 'admin_surveys'],
    ['key' => 'leads',        'label' => 'Leads & Round-Robin', 'route' => 'admin_leads'],
    ['key' => 'users',        'label' => 'Pengguna & Sales',    'route' => 'admin_users'],
    ['key' => 'settings',     'label' => 'Aturan Bisnis',       'route' => 'admin_settings'],
  ],
  'sales' => [
    ['key' => 'dashboard', 'label' => 'Dashboard Sales',  'route' => 'sales_dashboard'],
    ['key' => 'bookings',  'label' => 'Booking Ditugaskan','route' => 'sales_bookings'],
    ['key' => 'surveys',   'label' => 'Jadwal Survei',    'route' => 'sales_surveys'],
  ],
  default => [
    ['key' => 'dashboard', 'label' => 'Dashboard Member',  'route' => 'customer_dashboard'],
    ['key' => 'bookings',  'label' => 'Booking & Pembayaran','route' => 'customer_bookings'],
    ['key' => 'documents', 'label' => 'Pemberkasan KPR',   'route' => 'customer_documents'],
    ['key' => 'surveys',   'label' => 'Survei Lokasi',     'route' => 'customer_surveys'],
    ['key' => 'wishlist',  'label' => 'Wishlist Favorit',  'route' => 'customer_wishlist'],
    ['key' => 'profile',   'label' => 'Profil Saya',       'route' => 'customer_profile'],
  ],
};
?>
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
  <link rel="stylesheet" href="<?= e(asset_url('css/dashboard.css')) ?>">
</head>
<body class="dash-body">
<div class="dash-shell">
  <aside class="dash-sidebar" aria-label="Menu Dashboard">
    <a class="dash-brand" href="<?= e(route_url('home')) ?>">
      <span class="brand-mark" style="width:36px;height:36px">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
      </span>
      <div>
        <strong>Green Hill</strong>
        <span><?= e($roleLabel) ?></span>
      </div>
    </a>

    <nav class="dash-nav">
      <div class="dash-nav-label">Menu Utama</div>
      <?php foreach ($menus as $m): ?>
        <a class="dash-link <?= $activeMenu === $m['key'] ? 'active' : '' ?>" href="<?= e(route_url($m['route'])) ?>">
          <?= e($m['label']) ?>
        </a>
      <?php endforeach; ?>

      <div class="dash-nav-label">Website</div>
      <a class="dash-link" href="<?= e(route_url('home')) ?>">Landing Page</a>
      <a class="dash-link" href="<?= e(route_url('catalog')) ?>">Katalog Unit</a>
      <a class="dash-link" href="<?= e(route_url('calculator')) ?>">Kalkulator KPR</a>
    </nav>

    <div class="dash-user-card">
      <strong><?= e($user['name'] ?? '') ?></strong>
      <small><?= e($user['email'] ?? '') ?></small>
      <a class="btn btn-outline-light btn-sm btn-block" href="<?= e(route_url('logout')) ?>">Keluar Akun</a>
    </div>
  </aside>

  <div class="dash-main">
    <header class="dash-topbar">
      <div class="flex items-center gap-2">
        <button class="dash-mobile-btn" type="button" data-sidebar-toggle aria-label="Toggle Menu">☰</button>
        <h1><?= e(explode('—', $pageTitle ?? 'Dashboard')[0]) ?></h1>
      </div>
      <div class="flex items-center gap-2">
        <span class="badge badge-available"><?= e($roleLabel) ?></span>
        <a class="btn btn-ghost btn-sm" href="<?= e(route_url('catalog')) ?>">Lihat Unit</a>
      </div>
    </header>

    <div class="dash-content">
      <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
          <span><?= e($flash['message']) ?></span>
          <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
        </div>
      <?php endif; ?>

      <?php require $contentView; ?>
    </div>
  </div>
</div>
<script src="<?= e(asset_url('js/main.js')) ?>"></script>
</body>
</html>
