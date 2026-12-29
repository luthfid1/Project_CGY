<div class="tab-pills">
  <?php foreach (['all' => 'Semua', 'booking_pending' => 'Menunggu Verifikasi', 'pemberkasan' => 'Pemberkasan', 'slik_checking' => 'SLIK OJK', 'sp3k' => 'SP3K', 'akad_ppjb' => 'Akad/PPJB', 'bast' => 'BAST'] as $k => $lbl): ?>
    <a class="tab-pill <?= $statusFilter === $k ? 'active' : '' ?>" href="<?= e(route_url('sales_bookings', ['status' => $k])) ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode Booking</th><th>Calon Pembeli</th><th>Kavling</th><th>Metode / DP</th><th>Berkas</th><th>Status Pipeline</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="7" class="text-center text-muted">Tidak ada data booking pada filter ini.</td></tr>
        <?php else: foreach ($bookings as $b):
          $pm = pipeline_meta($b['pipeline_status']);
          $waMsg = "Halo {$b['customer_name']}, saya {$user['name']} dari Marketing Green Hill Taman Si Bolang. Terkait booking {$b['kode_booking']} ({$b['kode_unit']}), status saat ini: {$pm['label']}.";
        ?>
          <tr>
            <td><code><?= e($b['kode_booking']) ?></code><br><span class="text-xs text-muted"><?= e(tgl_indo($b['created_at'])) ?></span></td>
            <td><strong><?= e($b['customer_name']) ?></strong><br><span class="text-xs text-muted"><?= e($b['customer_phone']) ?></span></td>
            <td><strong><?= e($b['kode_unit']) ?></strong><br><span class="text-xs text-muted"><?= e($b['nama_cluster']) ?></span></td>
            <td><?= e(strtoupper($b['metode_bayar'])) ?><br><span class="text-xs text-muted">DP <?= (float)$b['dp_percent'] ?>% (<?= (int)$b['dp_installments'] ?>x)</span></td>
            <td><?= (int)$b['doc_count'] ?> file</td>
            <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
            <td>
              <div class="flex gap-2">
                <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($b['customer_phone'], $waMsg)) ?>">WA</a>
                <a class="btn btn-primary btn-sm" href="<?= e(route_url('sales_booking_detail', ['id' => $b['id']])) ?>">Detail</a>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
