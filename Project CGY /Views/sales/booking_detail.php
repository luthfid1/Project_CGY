<?php
$pm = pipeline_meta($booking['pipeline_status']);
$waMsg = "Halo {$booking['customer_name']}, saya {$user['name']} dari Marketing Green Hill Taman Si Bolang. Terkait pengajuan {$booking['kode_booking']} untuk kavling {$booking['kode_unit']} ({$booking['tipe_rumah']}), status saat ini: {$pm['label']}.";
?>
<div class="mb-2 flex justify-between items-center flex-wrap gap-2">
  <a class="btn btn-ghost btn-sm" href="<?= e(route_url($user['role'] === 'admin' ? 'admin_bookings' : 'sales_bookings')) ?>">&larr; Kembali ke Daftar</a>
  <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($booking['customer_phone'], $waMsg)) ?>">Hubungi Pembeli via WhatsApp</a>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2><?= e($booking['kode_booking']) ?> — <?= e($booking['kode_unit']) ?> (<?= e($booking['tipe_rumah']) ?>)</h2>
      <span class="text-xs text-muted"><?= e($booking['nama_cluster']) ?> · Pembeli: <strong><?= e($booking['customer_name']) ?></strong> (<?= e($booking['customer_phone']) ?>)</span>
    </div>
    <span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span>
  </div>
  <div class="panel-body">
    <div class="grid-4 mb-3">
      <div style="background:var(--bg-subtle);padding:12px;border-radius:10px"><span class="text-xs text-muted">Harga Snapshot</span><br><strong><?= e(rupiah($booking['harga_snapshot'])) ?></strong></div>
      <div style="background:var(--bg-subtle);padding:12px;border-radius:10px"><span class="text-xs text-muted">Booking Fee</span><br><strong><?= e(rupiah($booking['booking_fee_amount'])) ?></strong></div>
      <div style="background:var(--bg-subtle);padding:12px;border-radius:10px"><span class="text-xs text-muted">DP (<?= (float)$booking['dp_percent'] ?>% · <?= (int)$booking['dp_installments'] ?>x)</span><br><strong><?= e(rupiah($booking['dp_total_amount'])) ?></strong></div>
      <div style="background:var(--bg-subtle);padding:12px;border-radius:10px"><span class="text-xs text-muted">Plafon KPR (<?= e($booking['bank_name'] ?: '-') ?>)</span><br><strong><?= e(rupiah($booking['plafon_pinjaman'])) ?></strong></div>
    </div>

    <div class="stepper">
      <?php foreach (pipeline_steps() as $k => $info):
        $cls = $info['step'] < $pm['step'] ? 'done' : ($info['step'] === $pm['step'] ? 'current' : '');
      ?>
        <div class="step <?= $cls ?>">
          <div class="dot"><?= $info['step'] < $pm['step'] ? '✓' : $info['step'] ?></div>
          <div><?= e($info['short']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($booking['pipeline_status'] === 'booking_pending'): ?>
      <div style="margin-top:18px;padding:18px;background:var(--warning-bg);border:1px solid #f4cf86;border-radius:12px">
        <h3 style="margin:0 0 8px;font-size:15px">Verifikasi Pembayaran Booking Fee</h3>
        <p class="text-sm mb-2">
          <?php if (!empty($booking['payment_proof_path'])): ?>
            Pembeli telah mengunggah bukti transfer: <a target="_blank" style="font-weight:700;text-decoration:underline;color:var(--emerald-900)" href="<?= e(upload_url($booking['payment_proof_path'])) ?>">Buka Bukti Pembayaran</a>
          <?php else: ?>
            Pembeli belum mengunggah bukti pembayaran. Batas waktu hold: <strong><?= e(tgl_indo($booking['lock_expires_at'], true)) ?></strong>
          <?php endif; ?>
        </p>
        <div class="flex flex-wrap gap-2">
          <form method="POST" action="<?= e(route_url('sales_verify_booking')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
            <input type="hidden" name="decision" value="approve">
            <button type="submit" class="btn btn-success btn-sm">Approve (Lunas &amp; Buat Jadwal DP)</button>
          </form>
          <form method="POST" action="<?= e(route_url('sales_verify_booking')) ?>" class="flex gap-2" data-confirm="Tolak booking ini dan kembalikan kavling menjadi Tersedia?">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
            <input type="hidden" name="decision" value="reject">
            <input class="form-control" style="max-width:240px;padding:6px 10px" type="text" name="reason" placeholder="Alasan penolakan...">
            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
          </form>
        </div>
      </div>
    <?php elseif (!in_array($booking['pipeline_status'], ['expired','cancelled_by_customer','cancelled_kpr_rejected','refunded'], true)): ?>
      <form method="POST" action="<?= e(route_url('sales_update_pipeline')) ?>" class="mt-3" style="padding:18px;background:var(--emerald-50);border:1px solid #c5dbd0;border-radius:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
        <h3 style="margin:0 0 12px;font-size:15px">Perbarui Tahap Pipeline Pembelian</h3>
        <div class="form-grid">
          <div class="form-group mb-1">
            <label>Tahap Selanjutnya</label>
            <select class="form-control" name="pipeline_status">
              <?php foreach (['booking_paid' => 'Booking Terverifikasi', 'pemberkasan' => 'Pemberkasan KPR', 'slik_checking' => 'BI Checking / SLIK OJK', 'sp3k' => 'SP3K Disetujui Bank', 'akad_ppjb' => 'Akad Kredit / PPJB', 'bast' => 'Serah Terima Kunci (BAST)'] as $k => $lbl): ?>
                <option value="<?= $k ?>" <?= $booking['pipeline_status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group mb-1">
            <label>Bank KPR</label>
            <input class="form-control" type="text" name="bank_name" value="<?= e($booking['bank_name'] ?? '') ?>" placeholder="Mandiri / BCA / BTN / BSI">
          </div>
        </div>
        <div class="form-group mt-1">
          <label>Catatan Pembaruan</label>
          <input class="form-control" type="text" name="note" placeholder="Contoh: Hasil SLIK OJK kolektibilitas 1, lanjut analisis bank.">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan Status</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <!-- DOCUMENTS -->
  <div class="panel">
    <div class="panel-head"><h3>Dokumen Pemberkasan KPR (<?= count($documents) ?>)</h3></div>
    <div class="panel-body">
      <?php if (empty($documents)): ?>
        <p class="text-sm text-muted mb-0">Pembeli belum mengunggah dokumen.</p>
      <?php else: foreach ($documents as $d): ?>
        <div style="border:1px solid var(--border);border-radius:10px;padding:12px;margin-bottom:10px">
          <div class="flex justify-between items-center gap-2 mb-1">
            <strong class="text-sm"><?= e(doc_types()[$d['doc_type']] ?? $d['doc_type']) ?></strong>
            <a class="btn btn-ghost btn-sm" target="_blank" href="<?= e(upload_url($d['file_path'])) ?>">Buka File</a>
          </div>
          <form method="POST" action="<?= e(route_url('sales_review_doc')) ?>" class="flex flex-wrap gap-2 items-center mt-1">
            <?= csrf_field() ?>
            <input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
            <select class="form-control" style="max-width:140px;padding:6px 8px;font-size:12px" name="doc_status">
              <option value="pending" <?= $d['status'] === 'pending' ? 'selected' : '' ?>>Review</option>
              <option value="approved" <?= $d['status'] === 'approved' ? 'selected' : '' ?>>Diterima</option>
              <option value="revision" <?= $d['status'] === 'revision' ? 'selected' : '' ?>>Revisi</option>
            </select>
            <input class="form-control" style="flex:1;min-width:120px;padding:6px 8px;font-size:12px" type="text" name="review_note" value="<?= e($d['review_note'] ?? '') ?>" placeholder="Catatan...">
            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
          </form>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- PROGRESS NOTES -->
  <div class="panel">
    <div class="panel-head"><h3>Progress Notes (Riwayat Komunikasi)</h3></div>
    <div class="panel-body">
      <form method="POST" action="<?= e(route_url('sales_add_note')) ?>" class="mb-3">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
        <div class="form-group mb-1">
          <textarea class="form-control" name="note" required placeholder="Catat hasil follow-up telepon, chat WA, atau kabar dari bank..."></textarea>
        </div>
        <div class="flex justify-between items-center flex-wrap gap-2 mt-1">
          <div class="flex gap-2 items-center">
            <select class="form-control" style="width:auto;padding:6px 10px;font-size:12px" name="channel">
              <option value="whatsapp">WhatsApp</option>
              <option value="telepon">Telepon</option>
              <option value="kunjungan">Kunjungan</option>
              <option value="email">Email</option>
            </select>
            <label class="text-xs flex items-center gap-2"><input type="checkbox" name="is_visible_to_customer" value="1" checked> Terlihat pembeli</label>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Tambah Catatan</button>
        </div>
      </form>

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
    </div>
  </div>
</div>

<!-- TRANSACTIONS -->
<div class="panel">
  <div class="panel-head"><h3>Jadwal Pembayaran &amp; Cicilan DP</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Keterangan</th><th>Jatuh Tempo</th><th>Nominal</th><th>Status</th><th>Bukti</th></tr></thead>
      <tbody>
        <?php foreach ($transactions as $t): $tm = tx_status_meta($t['status']); ?>
          <tr>
            <td><code><?= e($t['tx_code']) ?></code></td>
            <td><?= e($t['description']) ?></td>
            <td><?= e(tgl_indo($t['due_date'])) ?></td>
            <td><strong><?= e(rupiah($t['amount'])) ?></strong></td>
            <td><span class="badge <?= e($tm['class']) ?>"><?= e($tm['label']) ?></span></td>
            <td><?= !empty($t['proof_path']) ? '<a target="_blank" style="color:var(--emerald-900);font-weight:700" href="' . e(upload_url($t['proof_path'])) . '">Lihat</a>' : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
