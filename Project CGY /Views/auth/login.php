<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-visual" style="background-image:url('<?= e(asset_url('img/clubhouse.jpg')) ?>')">
      <span class="eyebrow" style="align-self:flex-start;background:rgba(196,154,69,.25);color:#f3d28b">Portal Green Hill</span>
      <h2>Selamat Datang di Hunian Impian Anda</h2>
      <p>Pantau booking unit, unggah berkas KPR, jadwalkan survei lokasi, dan kelola transaksi properti secara transparan.</p>
    </div>

    <div class="auth-form-pane">
      <h1 style="font-family:var(--font-serif);font-size:28px;margin:0 0 6px;color:var(--emerald-950)">Masuk ke Akun</h1>
      <p class="text-sm text-muted mb-3">Gunakan akun Calon Pembeli, Sales, atau Admin.</p>

      <form method="POST" action="<?= e(route_url('login_submit')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email" placeholder="nama@email.com" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg mt-2">Masuk</button>
      </form>

      <p class="text-sm text-center mt-3 mb-0">
        Belum punya akun Calon Pembeli?
        <a href="<?= e(route_url('register')) ?>" style="color:var(--emerald-900);font-weight:700">Daftar Sekarang</a>
      </p>

     