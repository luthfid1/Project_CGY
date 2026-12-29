<div class="flex justify-between items-center flex-wrap gap-2 mb-3">
  <div class="tab-pills mb-0">
    <?php foreach (['all' => 'Semua', 'booking_pending' => 'Hold', 'pemberkasan' => 'Berkas', 'slik_checking' => 'SLIK', 'sp3k' => 'SP3K', 'bast' => 'BAST', 'cancelled_by_customer' => 'Hangus', 'cancelled_kpr_rejected' => 'Ditolak KPR', 'expired' => 'Expired'] as $k => $lbl): ?>
      <a class="tab-pill <?= $statusFilter === $k ? 'active' : '' ?>" href="<?= e(route_url('admin_bookings', ['status' => $k])) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="POST" action="<?= e(route_url('admin_release_expired')) ?>">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-outline btn-sm">Cek &amp; Lepas Unit Expired</button>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Pembeli</th><th>Unit</th><th>Sales</th><th>Harga / BF</th><th>Status</th><th>Refund / Hangus</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="8" class="text-center text-muted">Tidak ada data booking.</td></tr>
        <?php else: foreach ($bookings as $b): $pm = pipeline_meta($b['pipeline_status']); ?>
          <tr>
            <td><code><?= e($b['kode_booking']) ?></code><br><span class="text-xs text-muted"><?= e(tgl_indo($b['created_at'])) ?></span></td>
            <td><strong><?= e($b['customer_name']) ?></strong><br><span class="text-xs text-muted"><?= e($b['customer_phone']) ?></span></td>
            <td><strong><?= e($b['kode_unit']) ?></strong><br><span class="text-xs text-muted"><?= e($b['tipe_rumah']) ?></span></td>
            <td><?= e($b['sales_name'] ?: '-') ?></td>
            <td><?= e(rupiah_short($b['harga_snapshot'])) ?><br><span class="text-xs text-muted">BF <?= e(rupiah_short($b['booking_fee_amount'])) ?></span></td>
            <td><span class="badge <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
            <td class="text-xs">
              <?php if ($b['refund_amount'] > 0): ?>Refund: <strong><?= e(rupiah($b['refund_amount'])) ?></strong><br><?php endif; ?>
              <?php if ($b['forfeited_amount'] > 0): ?>Hangus: <strong style="color:var(--danger)"><?= e(rupiah($b['forfeited_amount'])) ?></strong><?php endif; ?>
              <?= ($b['refund_amount'] <= 0 && $b['forfeited_amount'] <= 0) ? '-' : '' ?>
            </td>
            <td>
              <div class="flex gap-2">
                <a class="btn btn-primary btn-sm" href="<?= e(route_url('sales_booking_detail', ['id' => $b['id']])) ?>">Kelola</a>
                <?php if (!in_array($b['pipeline_status'], ['bast','expired','cancelled_by_customer','cancelled_kpr_rejected','refunded'], true)): ?>
                  <details>
                    <summary class="btn btn-ghost btn-sm" style="color:var(--danger);list-style:none">Batal</summary>
                    <form method="POST" action="<?= e(route_url('admin_booking_cancel')) ?>" style="margin-top:8px;padding:10px;background:#fff8f7;border:1px solid #f5c2bc;border-radius:8px;min-width:220px">
                      <?= csrf_field() ?>
                      <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                      <select class="form-control mb-1" name="cancel_type" style="font-size:12px;padding:5px">
                        <option value="customer_cancel">Batal Pembeli (Hangus)</option>
                        <option value="kpr_rejected">KPR Ditolak Bank (Refund)</option>
                      </select>
                      <input class="form-control mb-1" type="number" name="refund_percent" placeholder="% Refund KPR (opsional)" min="0" max="100" style="font-size:12px;padding:5px">
                      <input class="form-control mb-1" type="text" name="reason" placeholder="Alasan..." required style="font-size:12px;padding:5px">
                      <button type="submit" class="btn btn-danger btn-sm btn-block">Proses Batal</button>
                    </form>
                  </details>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
