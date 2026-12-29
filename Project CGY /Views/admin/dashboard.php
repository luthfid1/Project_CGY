<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Kavling Tersedia</div>
    <div class="kpi-val" style="color:var(--success)"><?= (int)($unitStats['tersedia'] ?? 0) ?> <span class="text-sm text-muted">/ <?= (int)($unitStats['total'] ?? 0) ?></span></div>
    <div class="kpi-sub">Hold: <?= (int)($unitStats['booked'] ?? 0) ?> · Proses KPR: <?= (int)($unitStats['proses_kpr'] ?? 0) ?> · Terjual: <?= (int)($unitStats['terjual'] ?? 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Nilai Pipeline Aktif</div>
    <div class="kpi-val"><?= e(rupiah_short($bookingStats['pipeline_value'] ?? 0)) ?></div>
    <div class="kpi-sub"><?= (int)($bookingStats['active_pipeline'] ?? 0) ?> transaksi berjalan · <?= (int)($bookingStats['bast_count'] ?? 0) ?> BAST</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Booking Fee Masuk</div>
    <div class="kpi-val"><?= e(rupiah_short($revenue['booking_fee_paid'] ?? 0)) ?></div>
    <div class="kpi-sub">Cicilan DP masuk: <?= e(rupiah_short($revenue['dp_paid'] ?? 0)) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Menunggu Verifikasi</div>
    <div class="kpi-val" style="color:var(--warning)"><?= (int)($bookingStats['pending_count'] ?? 0) ?></div>
    <div class="kpi-sub">Refund: <?= e(rupiah_short($revenue['refund_total'] ?? 0)) ?> · Hangus: <?= e(rupiah_short($revenue['forfeited_total'] ?? 0)) ?></div>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Distribusi Pipeline Pembelian</h3></div>
    <div class="panel-body">
      <?php
        $totalBk = max(1, array_sum($pipelineDist));
        $barItems = [
          'booking_pending' => 'Booking (Hold)',
          'booking_paid'    => 'Booking Lunas',
          'pemberkasan'     => 'Pemberkasan',
          'slik_checking'   => 'SLIK OJK',
          'sp3k'            => 'SP3K Bank',
          'akad_ppjb'       => 'Akad / PPJB',
          'bast'            => 'BAST Kunci',
        ];
      ?>
      <div class="bar-chart">
        <?php foreach ($barItems as $k => $lbl):
          $val = $pipelineDist[$k] ?? 0;
          $pct = round(($val / $totalBk) * 100);
        ?>
          <div class="bar-row">
            <span><?= e($lbl) ?></span>
            <div class="bar-track"><div class="bar-fill <?= $k === 'bast' ? 'gold' : '' ?>" style="width:<?= max($val > 0 ? 6 : 0, $pct) ?>%"></div></div>
            <strong class="text-right"><?= $val ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h3>Beban Kerja Sales (Round-Robin)</h3>
      <a class="btn btn-outline btn-sm" href="<?= e(route_url('admin_leads')) ?>">Kelola Leads</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Sales</th><th>Leads</th><th>Aktif</th><th>BAST</th><th>Survei</th></tr></thead>
        <tbody>
          <?php foreach ($salesList as $sl): ?>
            <tr>
              <td><strong><?= e($sl['name']) ?></strong><?= (int)$sl['is_active'] === 0 ? ' <span class="badge badge-muted">Off</span>' : '' ?></td>
              <td><?= (int)$sl['total_leads'] ?></td>
              <td><?= (int)$sl['active_bookings'] ?></td>
              <td><strong><?= (int)$sl['closed_deals'] ?></strong></td>
              <td><?= (int)$sl['active_surveys'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h3>Booking Terbaru</h3>
    <div class="flex gap-2">
      <form method="POST" action="<?= e(route_url('admin_release_expired')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost btn-sm">Lepas Unit Expired</button>
      </form>
      <a class="btn btn-primary btn-sm" href="<?= e(route_url('admin_bookings')) ?>">Semua Booking</a>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Pembeli</th><th>Unit</th><th>Sales</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($recentBookings)): ?>
          <tr><td colspan="7" class="text-center text-muted">Belum ada booking.</td></tr>
        <?php else: foreach ($recentBookings as $b): $pm = pipeline_meta($b['pipeline_status']); ?>
          <tr>
            <td><code><?= e($b['kode_booking']) ?></code></td>
            <td><strong><?= e($b['customer_name']) ?></strong></td>
            <td><?= e($b['kode_unit']) ?></td>
            <td><?= e($b['sales_name'] ?: '-') ?></td>
            <td><?= e(rupiah_short($b['harga_snapshot'])) ?></td>
            <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
            <td><a class="btn btn-outline btn-sm" href="<?= e(route_url('sales_booking_detail', ['id' => $b['id']])) ?>">Detail</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
