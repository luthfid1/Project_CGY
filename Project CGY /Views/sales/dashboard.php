<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Menunggu Verifikasi</div>
    <div class="kpi-val" style="color:var(--warning)"><?= (int)$pendingCount ?></div>
    <div class="kpi-sub">Pengajuan booking baru</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pipeline Aktif</div>
    <div class="kpi-val"><?= (int)$activeCount ?></div>
    <div class="kpi-sub">Pemberkasan – Akad</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Closing (BAST)</div>
    <div class="kpi-val" style="color:var(--success)"><?= (int)$closedCount ?></div>
    <div class="kpi-sub">Serah terima kunci selesai</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Survei Mendatang</div>
    <div class="kpi-val"><?= (int)$upcomingCount ?></div>
    <div class="kpi-sub">Kunjungan yang ditugaskan</div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>Pengajuan Booking yang Ditugaskan ke Anda</h2>
    <a class="btn btn-outline btn-sm" href="<?= e(route_url('sales_bookings')) ?>">Lihat Semua</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Calon Pembeli</th><th>Unit</th><th>Harga / BF</th><th>Status</th><th>Kontak &amp; Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="6" class="text-center text-muted">Belum ada booking yang ditugaskan kepada Anda.</td></tr>
        <?php else: foreach ($bookings as $b):
          $pm = pipeline_meta($b['pipeline_status']);
          $waMsg = "Halo {$b['customer_name']}, saya {$user['name']} dari Marketing Green Hill Taman Si Bolang. Terkait pengajuan booking {$b['kode_booking']} untuk unit {$b['kode_unit']} ({$b['tipe_rumah']}), ada yang bisa saya bantu?";
        ?>
          <tr>
            <td><code><?= e($b['kode_booking']) ?></code></td>
            <td><strong><?= e($b['customer_name']) ?></strong><br><span class="text-xs text-muted"><?= e($b['customer_phone']) ?></span></td>
            <td><strong><?= e($b['kode_unit']) ?></strong><br><span class="text-xs text-muted"><?= e($b['tipe_rumah']) ?></span></td>
            <td><?= e(rupiah_short($b['harga_snapshot'])) ?><br><span class="text-xs text-muted">BF <?= e(rupiah($b['booking_fee_amount'])) ?></span></td>
            <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
            <td>
              <div class="flex gap-2">
                <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($b['customer_phone'], $waMsg)) ?>">WhatsApp</a>
                <a class="btn btn-primary btn-sm" href="<?= e(route_url('sales_booking_detail', ['id' => $b['id']])) ?>">Kelola</a>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>Jadwal Survei Lokasi Terdekat</h2>
    <a class="btn btn-outline btn-sm" href="<?= e(route_url('sales_surveys')) ?>">Kelola Survei</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Calon Pembeli</th><th>Tanggal &amp; Jam</th><th>Unit Diminati</th><th>Status</th><th>WhatsApp</th></tr></thead>
      <tbody>
        <?php if (empty($surveys)): ?>
          <tr><td colspan="6" class="text-center text-muted">Tidak ada jadwal survei mendatang.</td></tr>
        <?php else: foreach ($surveys as $sv):
          $sm = survey_status_meta($sv['status']);
          $waMsg = "Halo {$sv['customer_name']}, saya {$user['name']} dari Green Hill Taman Si Bolang. Mengonfirmasi jadwal survei lokasi ({$sv['kode_survei']}) pada " . tgl_indo($sv['survey_date']) . " pukul " . substr($sv['survey_time'], 0, 5) . " WIB.";
        ?>
          <tr>
            <td><code><?= e($sv['kode_survei']) ?></code></td>
            <td><strong><?= e($sv['customer_name']) ?></strong></td>
            <td><?= e(tgl_indo($sv['survey_date'])) ?> · <?= e(substr($sv['survey_time'], 0, 5)) ?> WIB</td>
            <td><?= e($sv['kode_unit'] ?: 'Kawasan Umum') ?></td>
            <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
            <td><a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($sv['customer_phone'], $waMsg)) ?>">Hubungi WA</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
