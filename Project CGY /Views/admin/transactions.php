<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Booking Fee Lunas</div><div class="kpi-val"><?= e(rupiah_short($summary['booking_fee_paid'] ?? 0)) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Cicilan DP Lunas</div><div class="kpi-val"><?= e(rupiah_short($summary['dp_paid'] ?? 0)) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Piutang Belum Bayar</div><div class="kpi-val"><?= e(rupiah_short($summary['receivables'] ?? 0)) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Hangus / Refund</div><div class="kpi-val"><?= e(rupiah_short($summary['forfeited_total'] ?? 0)) ?></div><div class="kpi-sub">Total Refund: <?= e(rupiah_short($summary['refund_total'] ?? 0)) ?></div></div>
</div>

<div class="tab-pills">
  <?php foreach (['all' => 'Semua', 'pending_verification' => 'Perlu Verifikasi', 'unpaid' => 'Belum Bayar', 'paid' => 'Lunas', 'forfeited' => 'Hangus', 'refunded' => 'Refund'] as $k => $lbl): ?>
    <a class="tab-pill <?= $statusFilter === $k ? 'active' : '' ?>" href="<?= e(route_url('admin_transactions', ['status' => $k])) ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode TX</th><th>Booking / Pembeli</th><th>Keterangan</th><th>Jatuh Tempo</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi.</td></tr>
        <?php else: foreach ($transactions as $t): $tm = tx_status_meta($t['status']); ?>
          <tr>
            <td><code><?= e($t['tx_code']) ?></code></td>
            <td><strong><?= e($t['kode_booking']) ?></strong> · <?= e($t['kode_unit']) ?><br><span class="text-xs text-muted"><?= e($t['customer_name']) ?></span></td>
            <td><?= e($t['description']) ?></td>
            <td><?= e(tgl_indo($t['due_date'])) ?></td>
            <td><strong><?= e(rupiah($t['amount'])) ?></strong></td>
            <td><span class="badge <?= e($tm['class']) ?>"><?= e($tm['label']) ?></span></td>
            <td>
              <div class="flex gap-2 items-center">
                <?php if (!empty($t['proof_path'])): ?>
                  <a class="btn btn-ghost btn-sm" target="_blank" href="<?= e(upload_url($t['proof_path'])) ?>">Bukti</a>
                <?php endif; ?>
                <?php if ($t['tx_type'] === 'refund' && $t['status'] === 'pending_verification'): ?>
                  <form method="POST" action="<?= e(route_url('admin_tx_verify')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tx_id" value="<?= (int)$t['id'] ?>">
                    <input type="hidden" name="action_type" value="refunded">
                    <button type="submit" class="btn btn-primary btn-sm">Tandai Refund Selesai</button>
                  </form>
                <?php elseif (in_array($t['status'], ['unpaid', 'pending_verification', 'overdue'], true)): ?>
                  <form method="POST" action="<?= e(route_url('admin_tx_verify')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tx_id" value="<?= (int)$t['id'] ?>">
                    <input type="hidden" name="action_type" value="paid">
                    <button type="submit" class="btn btn-success btn-sm">Verifikasi Lunas</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
