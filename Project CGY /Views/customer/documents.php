<div class="panel">
  <div class="panel-head">
    <h2>Portal Pemberkasan Persyaratan KPR</h2>
    <span class="text-xs text-muted">Format PDF / JPG / PNG · Maks. 2 MB per file</span>
  </div>
  <div class="panel-body">
    <?php if (empty($eligibleBookings)): ?>
      <div class="alert alert-warning mb-0">
        Portal pemberkasan hanya terbuka bagi Calon Pembeli yang <strong>Booking Fee-nya sudah diverifikasi LUNAS</strong> oleh tim Sales/Admin.
        <a href="<?= e(route_url('customer_bookings')) ?>" style="font-weight:700;text-decoration:underline;margin-left:6px">Cek Status Booking</a>
      </div>
    <?php else: ?>
      <form method="POST" action="<?= e(route_url('document_upload')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label for="booking_id">Pilih Kode Booking</label>
            <select class="form-control" id="booking_id" name="booking_id" required>
              <?php foreach ($eligibleBookings as $eb): ?>
                <option value="<?= (int)$eb['id'] ?>"><?= e($eb['kode_booking']) ?> — <?= e($eb['kode_unit']) ?> (<?= e($eb['tipe_rumah']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="doc_type">Jenis Dokumen</label>
            <select class="form-control" id="doc_type" name="doc_type" required>
              <?php foreach (doc_types() as $k => $lbl): ?>
                <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="document_file">File Dokumen (PDF/JPG/PNG, maks. 2 MB)</label>
          <input class="form-control" type="file" id="document_file" name="document_file" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="2" required>
        </div>
        <button type="submit" class="btn btn-primary">Unggah Dokumen</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Dokumen yang Sudah Diunggah</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Booking</th><th>Jenis Dokumen</th><th>Nama File</th><th>Ukuran</th><th>Status</th><th>Catatan Verifikasi</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($docs)): ?>
          <tr><td colspan="7" class="text-center text-muted">Belum ada dokumen yang diunggah.</td></tr>
        <?php else: foreach ($docs as $d):
          $dm = match ($d['status']) {
            'approved' => ['label' => 'Valid / Diterima', 'class' => 'badge-success'],
            'revision' => ['label' => 'Perlu Revisi', 'class' => 'badge-danger'],
            default    => ['label' => 'Menunggu Review', 'class' => 'badge-warning'],
          };
        ?>
          <tr>
            <td><code><?= e($d['kode_booking']) ?></code></td>
            <td><?= e(doc_types()[$d['doc_type']] ?? $d['doc_type']) ?></td>
            <td><?= e($d['original_name']) ?></td>
            <td><?= number_format($d['file_size'] / 1024, 0) ?> KB</td>
            <td><span class="badge <?= e($dm['class']) ?>"><?= e($dm['label']) ?></span></td>
            <td class="text-xs"><?= e($d['review_note'] ?: '-') ?></td>
            <td><a class="btn btn-ghost btn-sm" target="_blank" href="<?= e(upload_url($d['file_path'])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
