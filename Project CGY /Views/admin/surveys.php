<div class="panel">
  <div class="panel-head"><h2>Seluruh Jadwal Survei Lokasi</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Calon Pembeli</th><th>Unit</th><th>Jadwal</th><th>Sales</th><th>Status</th><th>Update</th></tr></thead>
      <tbody>
        <?php if (empty($surveys)): ?>
          <tr><td colspan="7" class="text-center text-muted">Belum ada jadwal survei.</td></tr>
        <?php else: foreach ($surveys as $sv): $sm = survey_status_meta($sv['status']); ?>
          <tr>
            <td><code><?= e($sv['kode_survei']) ?></code></td>
            <td><strong><?= e($sv['customer_name']) ?></strong><br><span class="text-xs text-muted"><?= e($sv['customer_phone']) ?></span></td>
            <td><?= e($sv['kode_unit'] ?: 'Kawasan Umum') ?></td>
            <td><?= e(tgl_indo($sv['survey_date'])) ?> · <?= e(substr($sv['survey_time'], 0, 5)) ?> WIB</td>
            <td><?= e($sv['sales_name'] ?: '-') ?></td>
            <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
            <td>
              <form method="POST" action="<?= e(route_url('sales_update_survey')) ?>" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="survey_id" value="<?= (int)$sv['id'] ?>">
                <select class="form-control" style="width:auto;padding:5px 8px;font-size:12px" name="status">
                  <?php foreach (['scheduled'=>'Dijadwalkan','confirmed'=>'Dikonfirmasi','completed'=>'Selesai','no_show'=>'No Show','cancelled'=>'Batal'] as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= $sv['status'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
