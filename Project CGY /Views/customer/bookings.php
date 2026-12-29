<div class="panel">
  <div class="panel-head">
    <h2>Informasi Rekening Resmi Developer</h2>
  </div>
  <div class="panel-body">
    <p class="mb-0 text-sm"><strong><?= e($settings['office_bank_info'] ?? 'Bank Mandiri a.n. PT Green Hill Si Bolang Propertindo') ?></strong><br>
    <span class="text-muted">Booking Fee sudah termasuk dan mengurangi total Uang Muka (DP). Mohon cantumkan <strong>Kode Booking</strong> pada berita transfer.</span></p>
  </div>
</div>

<?php if (empty($bookings)): ?>
  <div class="panel"><div class="panel-body text-center" style="padding:48px">
    <h3 style="margin:0 0 8px">Belum ada pengajuan booking</h3>
    <p class="text-muted mb-3">Temukan kavling impian Anda dan kunci unitnya selama 24 jam.</p>
    <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Buka Katalog Unit</a>
  </div></div>
<?php else: ?>
  <?php foreach ($bookings as $b):
    $meta = pipeline_meta($b['pipeline_status']);
    $txs = $transactionsByBooking[$b['id']] ?? [];
    $isTerminal = in_array($b['pipeline_status'], ['bast', 'expired', 'cancelled_by_customer', 'cancelled_kpr_rejected', 'refunded'], true);
  ?>
    <div class="panel">
      <div class="panel-head">
        <div>
          <h3><?= e($b['kode_booking']) ?> — <?= e($b['kode_unit']) ?> (<?= e($b['tipe_rumah']) ?>)</h3>
          <span class="text-xs text-muted"><?= e($b['nama_cluster']) ?> · Dibuat <?= e(tgl_indo($b['created_at'], true)) ?> · Metode: <?= e(strtoupper(str_replace('_', ' ', $b['metode_bayar']))) ?></span>
        </div>
        <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
      </div>

      <div class="panel-body">
        <div class="grid-4 mb-3">
          <div style="background:var(--bg-subtle);padding:12px;border-radius:10px">
            <span class="text-xs text-muted">Harga Unit</span><br><strong><?= e(rupiah($b['harga_snapshot'])) ?></strong>
          </div>
          <div style="background:var(--bg-subtle);padding:12px;border-radius:10px">
            <span class="text-xs text-muted">Booking Fee (Tanda Jadi)</span><br><strong><?= e(rupiah($b['booking_fee_amount'])) ?></strong>
          </div>
          <div style="background:var(--bg-subtle);padding:12px;border-radius:10px">
            <span class="text-xs text-muted">Total DP (<?= (float)$b['dp_percent'] ?>% · <?= (int)$b['dp_installments'] ?>x)</span><br><strong><?= e(rupiah($b['dp_total_amount'])) ?></strong>
          </div>
          <div style="background:var(--bg-subtle);padding:12px;border-radius:10px">
            <span class="text-xs text-muted">Plafon KPR (<?= e($b['bank_name'] ?: '-') ?>)</span><br><strong><?= e(rupiah($b['plafon_pinjaman'])) ?></strong>
          </div>
        </div>

        <?php if ($b['pipeline_status'] === 'booking_pending'): ?>
          <?php if (empty($b['payment_proof_path'])): ?>
            <div class="alert alert-warning">
              <span><strong>Batas Waktu Pembayaran (Lock Unit):</strong> <span data-countdown="<?= e($b['lock_expires_at']) ?>">menghitung...</span> (sampai <?= e(tgl_indo($b['lock_expires_at'], true)) ?>)</span>
            </div>
          <?php else: ?>
            <div class="alert alert-info">
              <span>Bukti pembayaran sudah diunggah pada <?= e(tgl_indo($b['payment_uploaded_at'], true)) ?>. Menunggu verifikasi dari Sales/Admin.
                <a target="_blank" style="text-decoration:underline;font-weight:700" href="<?= e(upload_url($b['payment_proof_path'])) ?>">Lihat Bukti</a>
              </span>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(route_url('booking_upload_proof')) ?>" enctype="multipart/form-data" class="flex flex-wrap gap-2 items-center mb-3" style="background:var(--emerald-50);padding:14px;border-radius:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
            <input class="form-control" style="max-width:340px" type="file" name="proof_file" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="2" required>
            <button type="submit" class="btn btn-primary btn-sm">Unggah Bukti Booking Fee</button>
            <span class="text-xs text-muted">PDF/JPG/PNG, maks. 2 MB</span>
          </form>
        <?php endif; ?>

        <?php if (in_array($b['pipeline_status'], ['cancelled_by_customer', 'cancelled_kpr_rejected', 'refunded', 'expired'], true)): ?>
          <div class="alert alert-danger">
            <div>
              <strong>Status Pembatalan: <?= e($meta['label']) ?></strong><br>
              Alasan: <?= e($b['cancellation_reason'] ?: '-') ?><br>
              Refund: <strong><?= e(rupiah($b['refund_amount'])) ?></strong> | Hangus: <strong><?= e(rupiah($b['forfeited_amount'])) ?></strong>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($txs)): ?>
          <h4 style="margin:0 0 10px;font-size:14px">Rincian Jadwal Pembayaran &amp; Cicilan DP</h4>
          <div class="table-wrap mb-3">
            <table class="data-table">
              <thead>
                <tr><th>Kode</th><th>Keterangan</th><th>Jatuh Tempo</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($txs as $t): $tm = tx_status_meta($t['status']); ?>
                  <tr>
                    <td><code><?= e($t['tx_code']) ?></code></td>
                    <td><?= e($t['description']) ?></td>
                    <td><?= e(tgl_indo($t['due_date'])) ?></td>
                    <td><strong><?= e(rupiah($t['amount'])) ?></strong></td>
                    <td><span class="badge <?= e($tm['class']) ?>"><?= e($tm['label']) ?></span></td>
                    <td>
                      <?php if ($t['tx_type'] !== 'booking_fee' && $t['tx_type'] !== 'refund' && in_array($t['status'], ['unpaid', 'overdue'], true)): ?>
                        <form method="POST" action="<?= e(route_url('tx_upload_proof')) ?>" enctype="multipart/form-data" class="flex gap-2 items-center">
                          <?= csrf_field() ?>
                          <input type="hidden" name="tx_id" value="<?= (int)$t['id'] ?>">
                          <input type="file" name="proof_file" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="2" required style="font-size:11px;max-width:165px">
                          <button type="submit" class="btn btn-primary btn-sm">Bayar</button>
                        </form>
                      <?php elseif (!empty($t['proof_path'])): ?>
                        <a class="text-xs" style="color:var(--emerald-900);font-weight:700" target="_blank" href="<?= e(upload_url($t['proof_path'])) ?>">Lihat Bukti</a>
                      <?php else: ?>
                        <span class="text-xs text-muted">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div class="flex justify-between items-center flex-wrap gap-2">
          <div class="flex gap-2 flex-wrap">
            <?php if (in_array($b['pipeline_status'], ['booking_paid','pemberkasan','slik_checking','sp3k','akad_ppjb'], true)): ?>
              <a class="btn btn-primary btn-sm" href="<?= e(route_url('customer_documents')) ?>">Unggah Berkas KPR</a>
            <?php endif; ?>
            <?php if (!empty($b['sales_phone'])): ?>
              <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($b['sales_phone'], 'Halo ' . $b['sales_name'] . ', saya ingin menanyakan progres booking ' . $b['kode_booking'] . ' unit ' . $b['kode_unit'] . '.')) ?>">WA Sales (<?= e($b['sales_name']) ?>)</a>
            <?php endif; ?>
          </div>

          <?php if (!$isTerminal): ?>
            <details>
              <summary class="btn btn-ghost btn-sm" style="color:var(--danger);list-style:none">Ajukan Pembatalan</summary>
              <form method="POST" action="<?= e(route_url('booking_cancel')) ?>" enctype="multipart/form-data" data-confirm="Yakin ingin membatalkan booking ini? Unit akan dilepas kembali." style="margin-top:12px;padding:16px;border:1px solid #f7c2bc;background:#fff8f7;border-radius:10px;max-width:480px">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <div class="form-group">
                  <label>Kategori Pembatalan</label>
                  <select class="form-control" name="cancel_type">
                    <option value="customer_cancel">Batal Sepihak Pembeli (Booking Fee HANGUS)</option>
                    <option value="kpr_rejected">KPR Ditolak Bank (Refund <?= e($settings['refund_kpr_rejected_percent'] ?? '100') ?>% + DP)</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Alasan Pembatalan</label>
                  <textarea class="form-control" name="reason" required placeholder="Jelaskan alasan pembatalan..."></textarea>
                </div>
                <div class="form-group">
                  <label>Surat Penolakan Bank (Wajib jika klaim Refund KPR)</label>
                  <input class="form-control" type="file" name="rejection_file" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="2">
                </div>
                <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Pembatalan</button>
              </form>
            </details>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
