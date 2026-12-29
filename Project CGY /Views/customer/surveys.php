<?php
$openHour = $settings['survey_open_hour'] ?? '09:00';
$closeHour = $settings['survey_close_hour'] ?? '16:00';
?>
<div class="panel">
  <div class="panel-head">
    <h2>Ajukan Jadwal Survei Lokasi (Site Visit)</h2>
    <span class="text-xs text-muted">Jam Operasional: <?= e($openHour) ?> – <?= e($closeHour) ?> WIB</span>
  </div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('survey_create')) ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label for="unit_id">Unit / Kavling yang Diminati</label>
          <select class="form-control" id="unit_id" name="unit_id">
            <option value="">Lihat Kawasan Umum / Belum Memilih</option>
            <?php foreach ($units as $u): ?>
              <option value="<?= (int)$u['id'] ?>" <?= $preselectUnitId === (int)$u['id'] ? 'selected' : '' ?>>
                <?= e($u['kode_unit']) ?> — <?= e($u['tipe_rumah']) ?> (<?= e($u['nama_cluster']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="jumlah_pengunjung">Jumlah Pengunjung</label>
          <input class="form-control" type="number" id="jumlah_pengunjung" name="jumlah_pengunjung" min="1" max="10" value="2">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="survey_date">Tanggal Kunjungan</label>
          <input class="form-control" type="date" id="survey_date" name="survey_date" min="<?= date('Y-m-d') ?>" required>
          <span class="form-hint">Tidak dapat memilih tanggal yang sudah berlalu.</span>
        </div>
        <div class="form-group">
          <label for="survey_time">Jam Kunjungan (<?= e($openHour) ?> – <?= e($closeHour) ?> WIB)</label>
          <select class="form-control" id="survey_time" name="survey_time" required>
            <?php
              $start = (int)substr($openHour, 0, 2);
              $end = (int)substr($closeHour, 0, 2);
              for ($h = $start; $h <= $end; $h++):
                $slot = str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ':00';
            ?>
              <option value="<?= $slot ?>"><?= $slot ?> WIB</option>
            <?php endfor; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="catatan_pembeli">Catatan untuk Tim Sales (Opsional)</label>
        <textarea class="form-control" id="catatan_pembeli" name="catatan_pembeli" placeholder="Misal: Ingin melihat contoh unit tipe 45/90 dan konsultasi KPR Syariah..."></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Ajukan Jadwal Survei</button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Riwayat &amp; Jadwal Survei Anda</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Tanggal &amp; Jam</th><th>Unit Diminati</th><th>Sales Pendamping</th><th>Status</th><th>Kontak</th></tr></thead>
      <tbody>
        <?php if (empty($surveys)): ?>
          <tr><td colspan="6" class="text-center text-muted">Belum ada jadwal survei lokasi.</td></tr>
        <?php else: foreach ($surveys as $sv): $sm = survey_status_meta($sv['status']); ?>
          <tr>
            <td><code><?= e($sv['kode_survei']) ?></code></td>
            <td><strong><?= e(tgl_indo($sv['survey_date'])) ?></strong><br><span class="text-xs text-muted"><?= e(substr($sv['survey_time'], 0, 5)) ?> WIB · <?= (int)$sv['jumlah_pengunjung'] ?> org</span></td>
            <td><?= e($sv['kode_unit'] ? $sv['kode_unit'] . ' (' . $sv['tipe_rumah'] . ')' : 'Kawasan Umum') ?></td>
            <td><?= e($sv['sales_name'] ?: 'Menunggu penugasan') ?></td>
            <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
            <td>
              <?php if (!empty($sv['sales_phone'])): ?>
                <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($sv['sales_phone'], 'Halo ' . $sv['sales_name'] . ', terkait jadwal survei ' . $sv['kode_survei'] . ' tanggal ' . tgl_indo($sv['survey_date']) . '.')) ?>">WA Sales</a>
              <?php else: ?>-<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
