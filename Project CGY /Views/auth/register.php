<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-visual" style="background-image:url('<?= e(asset_url('img/central-park.jpg')) ?>')">
      <span class="eyebrow" style="align-self:flex-start;background:rgba(196,154,69,.25);color:#f3d28b">Daftar Akun</span>
      <h2>Mulai Perjalanan Kepemilikan Rumah</h2>
      <p>Dengan akun Calon Pembeli, Anda dapat mengunci kavling selama 24 jam, menyimpan wishlist, dan menjadwalkan survei bersama tim sales kami.</p>
    </div>

    <div class="auth-form-pane">
      <h1 style="font-family:var(--font-serif);font-size:28px;margin:0 0 6px;color:var(--emerald-950)">Daftar Calon Pembeli</h1>
      <p class="text-sm text-muted mb-3">Gratis &amp; hanya butuh 1 menit.</p>

      <form method="POST" action="<?= e(route_url('register_submit')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="name">Nama Lengkap</label>
          <input class="form-control" type="text" id="name" name="name" placeholder="Contoh: Andi Wijaya" required>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label for="email">Email Aktif</label>
            <input class="form-control" type="email" id="email" name="email" placeholder="andi@email.com" required>
          </div>
          <div class="form-group">
            <label for="phone">No. WhatsApp</label>
            <input class="form-control" type="tel" id="phone" name="phone" placeholder="0812xxxxxxxx" required>
          </div>
        </div>
        <div class="form-group">
          <label for="alamat">Alamat Domisili</label>
          <input class="form-control" type="text" id="alamat" name="alamat" placeholder="Kota / Kecamatan saat ini">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" minlength="6" placeholder="Min. 6 karakter" required>
          </div>
          <div class="form-group">
            <label for="password_confirm">Ulangi Password</label>
            <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="6" placeholder="Konfirmasi password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg mt-1">Buat Akun &amp; Lanjutkan</button>
      </form>

      <p class="text-sm text-center mt-3 mb-0">
        Sudah memiliki akun?
        <a href="<?= e(route_url('login')) ?>" style="color:var(--emerald-900);font-weight:700">Masuk di sini</a>
      </p>
    </div>
  </div>
</section>
