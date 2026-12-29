<div class="panel">
  <div class="panel-head"><h2>Tambah Akun Sales / Admin Baru</h2></div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('admin_staff_create')) ?>">
      <?= csrf_field() ?>
      <div class="grid-4">
        <div class="form-group mb-0"><label>Nama Lengkap</label><input class="form-control" type="text" name="name" required></div>
        <div class="form-group mb-0"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="form-group mb-0"><label>No. WhatsApp</label><input class="form-control" type="tel" name="phone" placeholder="0813..."></div>
        <div class="form-group mb-0"><label>Role</label>
          <select class="form-control" name="role"><option value="sales">Sales / Agent</option><option value="admin">Admin</option></select>
        </div>
      </div>
      <div class="flex gap-2 items-end mt-2">
        <div class="form-group mb-0" style="max-width:260px;flex:1"><label>Password Awal</label><input class="form-control" type="password" name="password" minlength="6" required></div>
        <button type="submit" class="btn btn-primary">Buat Akun Staff</button>
      </div>
    </form>
  </div>
</div>

<div class="tab-pills">
  <?php foreach (['all' => 'Semua', 'admin' => 'Admin', 'sales' => 'Sales', 'customer' => 'Calon Pembeli'] as $k => $lbl): ?>
    <a class="tab-pill <?= $roleFilter === $k ? 'active' : '' ?>" href="<?= e($k === 'all' ? route_url('admin_users') : route_url('admin_users', ['role' => $k])) ?>"><?= $lbl ?></a>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Nama</th><th>Email / WA</th><th>Role</th><th>Terdaftar</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><strong><?= e($u['name']) ?></strong></td>
            <td class="text-xs"><?= e($u['email']) ?><br><?= e($u['phone'] ?: '-') ?></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'sales' ? 'badge-info' : 'badge-available') ?>"><?= e(strtoupper($u['role'])) ?></span></td>
            <td class="text-xs"><?= e(tgl_indo($u['created_at'])) ?></td>
            <td><span class="badge <?= (int)$u['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int)$u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td>
              <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                <form method="POST" action="<?= e(route_url('admin_user_toggle')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="btn btn-ghost btn-sm"><?= (int)$u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
              <?php else: ?>
                <span class="text-xs text-muted">Anda</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
