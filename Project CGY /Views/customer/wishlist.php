<?php if (empty($items)): ?>
  <div class="panel"><div class="panel-body text-center" style="padding:48px">
    <h3 style="margin:0 0 8px">Wishlist Anda Masih Kosong</h3>
    <p class="text-muted mb-3">Simpan unit favorit dari katalog untuk membandingkan harga dan spesifikasi kapan saja.</p>
    <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Jelajahi Katalog Unit</a>
  </div></div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($items as $u): $st = unit_status_meta($u['status']); ?>
      <article class="card unit-card">
        <div class="unit-thumb">
          <img src="<?= e(base_url($u['gambar'])) ?>" alt="<?= e($u['tipe_rumah']) ?>">
          <div class="unit-thumb-badges">
            <span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
            <form method="POST" action="<?= e(route_url('wishlist_toggle')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>">
              <button type="submit" class="wish-btn active" title="Hapus dari Wishlist">♥</button>
            </form>
          </div>
          <span class="unit-code-chip"><?= e($u['kode_unit']) ?></span>
        </div>
        <div class="unit-body">
          <div class="unit-cluster"><?= e($u['nama_cluster']) ?></div>
          <h3 class="unit-title"><?= e($u['tipe_rumah']) ?></h3>
          <div class="unit-price"><?= e(rupiah($u['harga'])) ?></div>
          <div class="unit-bf">LT <?= (int)$u['luas_tanah'] ?>m² / LB <?= (int)$u['luas_bangunan'] ?>m² · <?= (int)$u['kamar_tidur'] ?> KT</div>
          <div class="unit-actions">
            <a class="btn btn-primary btn-sm" style="flex:1" href="<?= e(route_url('unit_detail', ['id' => $u['id']])) ?>">Detail &amp; Booking</a>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('calculator', ['unit_id' => $u['id']])) ?>">KPR</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
