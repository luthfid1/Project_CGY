<div class="panel" style="max-width:760px">
  <div class="panel-head">
    <h2>Profil Calon Pembeli</h2>
    <?php if (!empty($profile['sales_name'])): ?>
      <span class="badge badge-info">Sales Anda: <?= e($profile['sales_name']) ?></span>
    <?php endif; ?>
  </div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('profile_update')) ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label for="name">Nama Lengkap (sesuai KTP)</label>
          <input class="form-control" type="text" id="name" name="name" value="<?= e($profile['name']) ?>" required>
        </div>
        <div class="form-group">
          <label for="email">Email (Login)</label>
          <input class="form-control" type="email" id="email" value="<?= e($profile['email']) ?>" disabled>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="phone">Nomor WhatsApp</label>
          <input class="form-control" type="tel" id="phone" name="phone" value="<?= e($profile['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label for="nik">NIK (16 Digit KTP)</label>
          <input class="form-control" type="text" id="nik" name="nik" maxlength="20" value="<?= e($profile['nik'] ?? '') ?>" placeholder="3217xxxxxxxxxxxx">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="pekerjaan">Pekerjaan / Instansi</label>
          <input class="form-control" type="text" id="pekerjaan" name="pekerjaan" value="<?= e($profile['pekerjaan'] ?? '') ?>" placeholder="Karyawan Swasta / PNS / Wirausaha">
        </div>
        <div class="form-group">
          <label for="penghasilan_bulanan">Penghasilan per Bulan (Rp)</label>
          <input class="form-control" type="number" id="penghasilan_bulanan" name="penghasilan_bulanan" value="<?= e($profile['penghasilan_bulanan'] ?? '') ?>" step="500000">
        </div>
      </div>

      <div class="form-group">
        <label for="alamat">Alamat Lengkap</label>
        <textarea class="form-control" id="alamat" name="alamat"><?= e($profile['alamat'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
    </form>
  </div>
</div>
