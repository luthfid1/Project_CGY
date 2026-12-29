<div class="panel">
  <div class="panel-head">
    <h2><?= $editUnit ? 'Edit Unit Kavling: ' . e($editUnit['kode_unit']) : 'Tambah Kavling / Unit Baru' ?></h2>
    <?php if ($editUnit): ?><a class="btn btn-ghost btn-sm" href="<?= e(route_url('admin_units')) ?>">Batal Edit</a><?php endif; ?>
  </div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('admin_unit_save')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($editUnit['id'] ?? 0) ?>">

      <div class="form-grid">
        <div class="form-group">
          <label>Cluster</label>
          <select class="form-control" name="cluster_id" required>
            <?php foreach ($clusters as $cl): ?>
              <option value="<?= (int)$cl['id'] ?>" <?= (int)($editUnit['cluster_id'] ?? 0) === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['nama_cluster']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Kode Unit (Unik)</label>
          <input class="form-control" type="text" name="kode_unit" value="<?= e($editUnit['kode_unit'] ?? '') ?>" placeholder="BP-A-04" required>
        </div>
      </div>

      <div class="grid-4">
        <div class="form-group"><label>Blok</label><input class="form-control" type="text" name="blok" value="<?= e($editUnit['blok'] ?? 'A') ?>" required></div>
        <div class="form-group"><label>No. Kavling</label><input class="form-control" type="text" name="nomor_kavling" value="<?= e($editUnit['nomor_kavling'] ?? '') ?>" required></div>
        <div class="form-group"><label>Tipe Rumah</label><input class="form-control" type="text" name="tipe_rumah" value="<?= e($editUnit['tipe_rumah'] ?? 'Tipe 36/72') ?>" required></div>
        <div class="form-group">
          <label>Status</label>
          <select class="form-control" name="status">
            <?php foreach (['tersedia' => 'Tersedia', 'booked' => 'Booked / Hold', 'proses_kpr' => 'Proses KPR', 'terjual' => 'Terjual', 'nonaktif' => 'Nonaktif'] as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= ($editUnit['status'] ?? 'tersedia') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid-4">
        <div class="form-group"><label>Harga (Rp)</label><input class="form-control" type="number" name="harga" value="<?= (int)($editUnit['harga'] ?? 450000000) ?>" step="5000000" required></div>
        <div class="form-group"><label>Booking Fee (Rp)</label><input class="form-control" type="number" name="booking_fee" value="<?= (int)($editUnit['booking_fee'] ?? 2500000) ?>" step="500000" required></div>
        <div class="form-group"><label>Min DP (%)</label><input class="form-control" type="number" name="min_dp_percent" value="<?= (float)($editUnit['min_dp_percent'] ?? 10) ?>" min="5" max="80"></div>
        <div class="form-group"><label>Opsi Cicil DP</label><input class="form-control" type="text" name="dp_installment_options" value="<?= e($editUnit['dp_installment_options'] ?? '1,3,6') ?>"></div>
      </div>

      <div class="grid-4">
        <div class="form-group"><label>Luas Tanah (m²)</label><input class="form-control" type="number" name="luas_tanah" value="<?= (int)($editUnit['luas_tanah'] ?? 72) ?>" required></div>
        <div class="form-group"><label>Luas Bangunan (m²)</label><input class="form-control" type="number" name="luas_bangunan" value="<?= (int)($editUnit['luas_bangunan'] ?? 36) ?>" required></div>
        <div class="form-group"><label>Kamar Tidur</label><input class="form-control" type="number" name="kamar_tidur" value="<?= (int)($editUnit['kamar_tidur'] ?? 2) ?>"></div>
        <div class="form-group"><label>Kamar Mandi</label><input class="form-control" type="number" name="kamar_mandi" value="<?= (int)($editUnit['kamar_mandi'] ?? 1) ?>"></div>
      </div>

      <div class="grid-4">
        <div class="form-group"><label>Lantai</label><input class="form-control" type="number" name="jumlah_lantai" value="<?= (int)($editUnit['jumlah_lantai'] ?? 1) ?>"></div>
        <div class="form-group"><label>Carport</label><input class="form-control" type="number" name="carport" value="<?= (int)($editUnit['carport'] ?? 1) ?>"></div>
        <div class="form-group"><label>Arah Hadap</label>
          <select class="form-control" name="arah_hadap">
            <?php foreach (['Timur','Utara','Selatan','Barat','Timur Laut','Tenggara','Barat Laut','Barat Daya'] as $h): ?>
              <option value="<?= $h ?>" <?= ($editUnit['arah_hadap'] ?? 'Timur') === $h ? 'selected' : '' ?>><?= $h ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Foto Unit</label>
          <select class="form-control" name="gambar">
            <option value="Assets/img/type-36.jpg" <?= ($editUnit['gambar'] ?? '') === 'Assets/img/type-36.jpg' ? 'selected' : '' ?>>Tipe 36 Minimalis</option>
            <option value="Assets/img/type-45.jpg" <?= ($editUnit['gambar'] ?? '') === 'Assets/img/type-45.jpg' ? 'selected' : '' ?>>Tipe 45 Tropis</option>
            <option value="Assets/img/type-60.jpg" <?= ($editUnit['gambar'] ?? '') === 'Assets/img/type-60.jpg' ? 'selected' : '' ?>>Tipe 60 2 Lantai</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label>Deskripsi Unit</label>
        <textarea class="form-control" name="deskripsi"><?= e($editUnit['deskripsi'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label>Spesifikasi Teknis</label>
        <textarea class="form-control" name="spesifikasi"><?= e($editUnit['spesifikasi'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" <?= !empty($editUnit['is_featured']) ? 'checked' : '' ?>> Tampilkan di Unit Unggulan Landing Page</label>
      </div>

      <button type="submit" class="btn btn-primary"><?= $editUnit ? 'Perbarui Unit' : 'Simpan Unit Baru' ?></button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Daftar Seluruh Kavling (<?= count($units) ?>)</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Cluster</th><th>Tipe / Spek</th><th>Harga</th><th>BF</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($units as $u): $st = unit_status_meta($u['status']); ?>
          <tr>
            <td><strong><?= e($u['kode_unit']) ?></strong><?= !empty($u['is_featured']) ? ' <span class="badge badge-info">★</span>' : '' ?></td>
            <td><?= e($u['nama_cluster']) ?></td>
            <td><?= e($u['tipe_rumah']) ?><br><span class="text-xs text-muted">LT <?= (int)$u['luas_tanah'] ?> / LB <?= (int)$u['luas_bangunan'] ?> · <?= (int)$u['kamar_tidur'] ?> KT</span></td>
            <td><strong><?= e(rupiah($u['harga'])) ?></strong></td>
            <td><?= e(rupiah($u['booking_fee'])) ?></td>
            <td><span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span></td>
            <td>
              <div class="flex gap-2">
                <a class="btn btn-outline btn-sm" href="<?= e(route_url('admin_units', ['edit' => $u['id']])) ?>">Edit</a>
                <form method="POST" action="<?= e(route_url('admin_unit_delete')) ?>" data-confirm="Hapus unit <?= e($u['kode_unit']) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
