<div class="panel">
  <div class="panel-head"><h2>Distribusi Beban Sales (Algoritma Round-Robin)</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Nama Sales</th><th>Kontak</th><th>Total Leads</th><th>Booking Aktif</th><th>BAST</th><th>Terakhir Ditugaskan</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($salesList as $sl): ?>
          <tr>
            <td><strong><?= e($sl['name']) ?></strong></td>
            <td class="text-xs"><?= e($sl['email']) ?><br><?= e($sl['phone']) ?></td>
            <td><strong><?= (int)$sl['total_leads'] ?></strong></td>
            <td><?= (int)$sl['active_bookings'] ?></td>
            <td><?= (int)$sl['closed_deals'] ?></td>
            <td class="text-xs"><?= e(tgl_indo($sl['last_assigned_at'], true)) ?></td>
            <td><span class="badge <?= (int)$sl['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int)$sl['is_active'] === 1 ? 'Aktif' : 'Off' ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Rekap Data Prospek (Leads) &amp; Re-Assign Sales</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Calon Pembeli</th><th>Sumber</th><th>Status Lead</th><th>Aktivitas</th><th>Sales Saat Ini / Pindah</th><th>WA</th></tr></thead>
      <tbody>
        <?php foreach ($leads as $l): ?>
          <tr>
            <td><strong><?= e($l['name']) ?></strong><br><span class="text-xs text-muted"><?= e($l['email']) ?> · <?= e($l['phone']) ?></span></td>
            <td><span class="badge badge-muted"><?= e(strtoupper($l['lead_source'])) ?></span></td>
            <td><span class="badge badge-info"><?= e(ucfirst(str_replace('_', ' ', $l['lead_status']))) ?></span></td>
            <td class="text-xs"><?= (int)$l['total_bookings'] ?> booking · <?= (int)$l['total_surveys'] ?> survei</td>
            <td>
              <form method="POST" action="<?= e(route_url('admin_lead_reassign')) ?>" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="customer_id" value="<?= (int)$l['id'] ?>">
                <select class="form-control" style="width:auto;padding:5px 8px;font-size:12px" name="sales_id">
                  <?php foreach ($salesList as $sl): ?>
                    <option value="<?= (int)$sl['id'] ?>" <?= (int)$l['assigned_sales_id'] === (int)$sl['id'] ? 'selected' : '' ?>><?= e($sl['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Assign</button>
              </form>
            </td>
            <td><a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($l['phone'], 'Halo ' . $l['name'] . ', salam dari manajemen Green Hill Taman Si Bolang.')) ?>">WA</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
