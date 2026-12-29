<div class="panel">
  <div class="panel-head"><h2>Jadwal Survei Lokasi yang Ditugaskan</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Calon Pembeli</th><th>Jadwal</th><th>Unit</th><th>Status &amp; Hasil Kunjungan</th><th>WA</th></tr></thead>
      <tbody>
        <?php if (empty($surveys)): ?>
          <tr><td colspan="6" class="text-center text-muted">Belum ada jadwal survei yang ditugaskan.</td></tr>
        <?php else: foreach ($surveys as $sv):
          $waMsg = "Halo {$sv['customer_name']}, saya {$user['name']} dari Green Hill Taman Si Bolang. Mengonfirmasi jadwal survei lokasi ({$sv['kode_survei']}) pada " . tgl_indo($sv['survey_date']) . " pukul " . substr($sv['survey_time'], 0, 5) . " WIB.";
        ?>
          <tr>
            <td><code><?= e($sv['kode_survei']) ?></code></td>
            <td><strong><?= e($sv['customer_name']) ?></strong><br><span class="text-xs text-muted"><?= e($sv['customer_phone']) ?></span></td>
            <td><strong><?= e(tgl_indo($sv['survey_date'])) ?></strong><br><span class="text-xs text-muted"><?= e(substr($sv['survey_time'], 0, 5)) ?> WIB · <?= (int)$sv['jumlah_pengunjung'] ?> org</span></td>
            <td><?= e($sv['kode_unit'] ? $sv['kode_unit'] . ' (' . $sv['tipe_rumah'] . ')' : 'Kawasan Umum') ?><br><span class="text-xs text-muted"><?= e($sv['catatan_pembeli'] ?? '') ?></span></td>
            <td>
              <form method="POST" action="<?= e(route_url('sales_update_survey')) ?>" class="flex flex-wrap gap-2 items-center">
                <?= csrf_field() ?>
                <input type="hidden" name="survey_id" value="<?= (int)$sv['id'] ?>">
                <select class="form-control" style="width:auto;padding:6px 8px;font-size:12px" name="status">
                  <?php foreach (['scheduled' => 'Dijadwalkan', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'no_show' => 'Tidak Hadir', 'cancelled' => 'Dibatalkan'] as $k => $lbl): ?>
                    <option value="<?= $k ?>" <?= $sv['status'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                  <?php endforeach; ?>
                </select>
                <input class="form-control" style="max-width:170px;padding:6px 8px;font-size:12px" type="text" name="hasil_survei" value="<?= e($sv['hasil_survei'] ?? '') ?>" placeholder="Hasil / minat...">
                <button type="submit" class="btn btn-primary btn-sm">Update</button>
              </form>
            </td>
            <td><a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($sv['customer_phone'], $waMsg)) ?>">WA</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
