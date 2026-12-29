<div class="panel">
  <div class="panel-head">
    <h2><?= $editCluster ? 'Edit Cluster: ' . e($editCluster['nama_cluster']) : 'Tambah Cluster Baru' ?></h2>
    <?php if ($editCluster): ?><a class="btn btn-ghost btn-sm" href="<?= e(route_url('admin_clusters')) ?>">Batal Edit</a><?php endif; ?>
  </div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('admin_cluster_save')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($editCluster['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Kode Cluster</label>
          <input class="form-control" type="text" name="kode_cluster" maxlength="20" value="<?= e($editCluster['kode_cluster'] ?? '') ?>" placeholder="Misal: BP" required>
        </div>
        <div class="form-group">
          <label>Nama Cluster</label>
          <input class="form-control" type="text" name="nama_cluster" value="<?= e($editCluster['nama_cluster'] ?? '') ?>" placeholder="Cluster Bukit Pinus" required>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>Booking Fee Default (Rp)</label>
          <input class="form-control" type="number" name="default_booking_fee" value="<?= (int)($editCluster['default_booking_fee'] ?? 2500000) ?>" step="500000" required>
        </div>
        <div class="form-group">
          <label>Gambar Cluster</label>
          <select class="form-control" name="gambar">
            <?php foreach (['Assets/img/type-36.jpg' => 'Tipe 36 Minimalis', 'Assets/img/type-45.jpg' => 'Tipe 45 Tropis', 'Assets/img/type-60.jpg' => 'Tipe 60 2 Lantai', 'Assets/img/central-park.jpg' => 'Central Park', 'Assets/img/clubhouse.jpg' => 'Clubhouse'] as $path => $lbl): ?>
              <option value="<?= $path ?>" <?= ($editCluster['gambar'] ?? '') === $path ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Tagline Singkat</label>
        <input class="form-control" type="text" name="tagline" value="<?= e($editCluster['tagline'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Deskripsi</label>
        <textarea class="form-control" name="deskripsi"><?= e($editCluster['deskripsi'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label>Fasilitas (pisahkan koma)</label>
        <input class="form-control" type="text" name="fasilitas" value="<?= e($editCluster['fasilitas'] ?? '') ?>" placeholder="Taman Bermain, One Gate, CCTV 24 Jam">
      </div>
      <div class="form-group">
        <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" <?= !isset($editCluster) || (int)($editCluster['is_active'] ?? 1) === 1 ? 'checked' : '' ?>> Cluster Aktif Ditampilkan</label>
      </div>
      <button type="submit" class="btn btn-primary"><?= $editCluster ? 'Simpan Perubahan' : 'Tambah Cluster' ?></button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Daftar Cluster Kawasan</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Nama Cluster</th><th>Booking Fee</th><th>Unit (Tersedia/Total)</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($clusters as $cl): ?>
          <tr>
            <td><strong><?= e($cl['kode_cluster']) ?></strong></td>
            <td><strong><?= e($cl['nama_cluster']) ?></strong><br><span class="text-xs text-muted"><?= e($cl['tagline']) ?></span></td>
            <td><?= e(rupiah($cl['default_booking_fee'])) ?></td>
            <td><?= (int)$cl['available_units'] ?> / <?= (int)$cl['total_units'] ?></td>
            <td><span class="badge <?= (int)$cl['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int)$cl['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td>
              <div class="flex gap-2">
                <a class="btn btn-outline btn-sm" href="<?= e(route_url('admin_clusters', ['edit' => $cl['id']])) ?>">Edit</a>
                <form method="POST" action="<?= e(route_url('admin_cluster_delete')) ?>" data-confirm="Hapus cluster ini?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$cl['id'] ?>">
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
