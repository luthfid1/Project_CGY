<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Booking Aktif</div>
    <div class="kpi-val"><?= count(array_filter($bookings, fn($b) => !in_array($b['pipeline_status'], ['expired','cancelled_by_customer','cancelled_kpr_rejected','refunded'], true))) ?></div>
    <div class="kpi-sub">Total riwayat: <?= count($bookings) ?> pengajuan</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Survei Lokasi</div>
    <div class="kpi-val"><?= count(array_filter($surveys, fn($s) => in_array($s['status'], ['scheduled','confirmed'], true))) ?></div>
    <div class="kpi-sub">Jadwal aktif mendatang</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Dokumen KPR</div>
    <div class="kpi-val"><?= count($docs) ?></div>
    <div class="kpi-sub"><?= count(array_filter($docs, fn($d) => $d['status'] === 'approved')) ?> terverifikasi</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Wishlist</div>
    <div class="kpi-val"><?= count($wishlists) ?></div>
    <div class="kpi-sub">Unit favorit tersimpan</div>
  </div>
</div>

<?php if ($activeBooking):
  $meta = pipeline_meta($activeBooking['pipeline_status']);
  $curStep = $meta['step'];
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Progress Pembelian Aktif — <?= e($activeBooking['kode_booking']) ?></h2>
      <span class="text-sm text-muted"><?= e($activeBooking['nama_cluster']) ?> · <?= e($activeBooking['tipe_rumah']) ?> (<?= e($activeBooking['kode_unit']) ?>)</span>
    </div>
    <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
  </div>
  <div class="panel-body">
    <?php if ($activeBooking['pipeline_status'] === 'booking_pending' && !empty($activeBooking['lock_expires_at']) && empty($activeBooking['payment_proof_path'])): ?>
      <div class="alert alert-warning">
        <div>
          <strong>Segera Selesaikan Pembayaran Booking Fee <?= e(rupiah($activeBooking['booking_fee_amount'])) ?></strong><br>
          Sisa waktu kunci unit (anti double-booking): <strong data-countdown="<?= e($activeBooking['lock_expires_at']) ?>">menghitung...</strong>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(route_url('customer_bookings')) ?>">Unggah Bukti Bayar</a>
      </div>
    <?php endif; ?>

    <div class="stepper">
      <?php foreach (pipeline_steps() as $key => $info):
        $cls = $info['step'] < $curStep ? 'done' : ($info['step'] === $curStep ? 'current' : '');
      ?>
        <div class="step <?= $cls ?>">
          <div class="dot"><?= $info['step'] < $curStep ? '✓' : $info['step'] ?></div>
          <div><?= e($info['short']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="flex justify-between items-center flex-wrap gap-2 mt-2">
      <div class="text-sm">
        <?php if (!empty($activeBooking['sales_name'])): ?>
          Sales Pendamping: <strong><?= e($activeBooking['sales_name']) ?></strong>
        <?php endif; ?>
      </div>
      <div class="flex gap-2">
        <?php if (!empty($activeBooking['sales_phone'])): ?>
          <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($activeBooking['sales_phone'], 'Halo ' . $activeBooking['sales_name'] . ', saya ' . $profile['name'] . ' (Booking ' . $activeBooking['kode_booking'] . ').')) ?>">Hubungi Sales via WA</a>
        <?php endif; ?>
        <a class="btn btn-outline btn-sm" href="<?= e(route_url('customer_bookings')) ?>">Kelola Booking</a>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="panel">
  <div class="panel-body flex justify-between items-center flex-wrap gap-3">
    <div>
      <h2 style="margin:0 0 6px;font-family:var(--font-serif)">Belum Ada Booking Unit Aktif</h2>
      <p class="text-muted mb-0">Pilih kavling yang tersedia untuk mengunci unit selama 24 jam atau jadwalkan kunjungan survei lokasi terlebih dahulu.</p>
    </div>
    <div class="flex gap-2">
      <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Pilih Unit</a>
      <a class="btn btn-outline" href="<?= e(route_url('customer_surveys')) ?>">Jadwalkan Survei</a>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="grid-2">
  <div class="panel mb-0">
    <div class="panel-head">
      <h3>Catatan &amp; Riwayat Komunikasi</h3>
    </div>
    <div class="panel-body">
      <?php if (empty($notes)): ?>
        <p class="text-sm text-muted mb-0">Belum ada catatan komunikasi dari tim Sales.</p>
      <?php else: ?>
        <div class="note-list">
          <?php foreach ($notes as $n): ?>
            <div class="note-item channel-<?= e($n['channel']) ?>">
              <div class="note-meta">
                <strong><?= e($n['author_name']) ?> · <?= e(strtoupper($n['channel'])) ?></strong>
                <span><?= e(tgl_indo($n['created_at'], true)) ?></span>
              </div>
              <div><?= e($n['note']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel mb-0">
    <div class="panel-head">
      <h3>Jadwal Survei Mendatang</h3>
      <a class="btn btn-outline btn-sm" href="<?= e(route_url('customer_surveys')) ?>">+ Ajukan Survei</a>
    </div>
    <div class="panel-body">
      <?php if (empty($surveys)): ?>
        <p class="text-sm text-muted mb-0">Anda belum menjadwalkan kunjungan lokasi.</p>
      <?php else: ?>
        <div style="display:grid;gap:10px">
          <?php foreach (array_slice($surveys, 0, 4) as $sv): $sm = survey_status_meta($sv['status']); ?>
            <div style="padding:12px 14px;border:1px solid var(--border);border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px">
              <div>
                <strong><?= e($sv['kode_survei']) ?></strong> · <?= e(tgl_indo($sv['survey_date'])) ?> (<?= e(substr($sv['survey_time'], 0, 5)) ?> WIB)
                <div class="text-xs text-muted"><?= e($sv['kode_unit'] ? $sv['kode_unit'] . ' - ' . $sv['tipe_rumah'] : 'Survei Kawasan Umum') ?></div>
              </div>
              <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
