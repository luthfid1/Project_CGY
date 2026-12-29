<div class="panel" style="max-width:860px">
  <div class="panel-head">
    <h2>Pengaturan Aturan Bisnis Developer</h2>
    <span class="text-xs text-muted">Berlaku otomatis untuk kalkulator KPR, penguncian kavling, refund, dan survei</span>
  </div>
  <div class="panel-body">
    <form method="POST" action="<?= e(route_url('admin_settings_save')) ?>">
      <?= csrf_field() ?>
      <?php foreach ($settingsRows as $row): ?>
        <div class="form-group">
          <label for="st_<?= e($row['setting_key']) ?>">
            <strong><?= e($row['setting_key']) ?></strong>
            <?php if (!empty($row['description'])): ?>
              <span class="form-hint" style="font-weight:400"> — <?= e($row['description']) ?></span>
            <?php endif; ?>
          </label>
          <input class="form-control" type="text" id="st_<?= e($row['setting_key']) ?>" name="settings[<?= e($row['setting_key']) ?>]" value="<?= e($row['setting_value']) ?>">
        </div>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-primary btn-lg">Simpan Semua Pengaturan</button>
    </form>
  </div>
</div>
