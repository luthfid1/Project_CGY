<section class="page-hero-bar">
  <div class="container">
    <h1>Katalog Kavling &amp; Tipe Rumah</h1>
    <p>Filter berdasarkan cluster, kisaran harga, luas tanah (LT), luas bangunan (LB), kamar tidur, dan urutkan sesuai kebutuhan Anda.</p>
  </div>
</section>

<div class="container" style="padding-bottom:84px">
  <form class="filter-panel" method="GET" action="<?= e(base_url('index.php')) ?>">
    <input type="hidden" name="page" value="catalog">
    <div class="filter-row">
      <div class="form-group mb-0">
        <label for="q">Cari Kode / Cluster</label>
        <input class="form-control" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Misal: LA-C-01, Pinus...">
      </div>
      <div class="form-group mb-0">
        <label for="cluster_id">Cluster</label>
        <select class="form-control" id="cluster_id" name="cluster_id">
          <option value="">Semua Cluster</option>
          <?php foreach ($clusters as $cl): ?>
            <option value="<?= (int)$cl['id'] ?>" <?= (string)$filters['cluster_id'] === (string)$cl['id'] ? 'selected' : '' ?>><?= e($cl['nama_cluster']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group mb-0">
        <label for="tipe_rumah">Tipe Rumah</label>
        <select class="form-control" id="tipe_rumah" name="tipe_rumah">
          <option value="">Semua Tipe</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>" <?= $filters['tipe_rumah'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group mb-0">
        <label for="harga_max">Harga Maksimal</label>
        <select class="form-control" id="harga_max" name="harga_max">
          <option value="">Tanpa Batas</option>
          <?php foreach ([450000000 => '≤ Rp450 Jt', 600000000 => '≤ Rp600 Jt', 750000000 => '≤ Rp750 Jt', 950000000 => '≤ Rp950 Jt', 1200000000 => '≤ Rp1,2 M'] as $val => $lbl): ?>
            <option value="<?= $val ?>" <?= (string)$filters['harga_max'] === (string)$val ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group mb-0">
        <label for="kamar_tidur">Min. Kamar Tidur</label>
        <select class="form-control" id="kamar_tidur" name="kamar_tidur">
          <option value="">Semua</option>
          <option value="2" <?= $filters['kamar_tidur'] === '2' ? 'selected' : '' ?>>2+ Kamar</option>
          <option value="3" <?= $filters['kamar_tidur'] === '3' ? 'selected' : '' ?>>3+ Kamar</option>
          <option value="4" <?= $filters['kamar_tidur'] === '4' ? 'selected' : '' ?>>4+ Kamar</option>
        </select>
      </div>
    </div>

    <div class="filter-row mt-2">
      <div class="form-group mb-0">
        <label for="lt_min">Luas Tanah Min (m²)</label>
        <input class="form-control" type="number" id="lt_min" name="lt_min" value="<?= e($filters['lt_min']) ?>" placeholder="Misal: 72">
      </div>
      <div class="form-group mb-0">
        <label for="lb_min">Luas Bangunan Min (m²)</label>
        <input class="form-control" type="number" id="lb_min" name="lb_min" value="<?= e($filters['lb_min']) ?>" placeholder="Misal: 36">
      </div>
      <div class="form-group mb-0">
        <label for="status">Status Unit</label>
        <select class="form-control" id="status" name="status">
          <option value="">Semua Status</option>
          <option value="tersedia" <?= $filters['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
          <option value="booked" <?= $filters['status'] === 'booked' ? 'selected' : '' ?>>Booked / Hold</option>
          <option value="proses_kpr" <?= $filters['status'] === 'proses_kpr' ? 'selected' : '' ?>>Proses KPR</option>
          <option value="terjual" <?= $filters['status'] === 'terjual' ? 'selected' : '' ?>>Terjual</option>
        </select>
      </div>
      <div class="form-group mb-0">
        <label for="sort">Urutkan</label>
        <select class="form-control" id="sort" name="sort">
          <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Listing Terbaru</option>
          <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>>Harga Termurah</option>
          <option value="termahal" <?= $sort === 'termahal' ? 'selected' : '' ?>>Harga Termahal</option>
          <option value="lt_terluas" <?= $sort === 'lt_terluas' ? 'selected' : '' ?>>Luas Tanah Terluas</option>
        </select>
      </div>
      <div class="flex gap-2">
        <button type="submit" class="btn btn-primary" style="flex:1">Terapkan</button>
        <a class="btn btn-ghost" href="<?= e(route_url('catalog')) ?>">Reset</a>
      </div>
    </div>
  </form>

  <div class="catalog-toolbar">
    <p class="mb-0 text-sm text-muted">Menampilkan <strong><?= count($units) ?></strong> kavling sesuai kriteria.</p>
    <a class="btn btn-outline btn-sm" href="<?= e(route_url('calculator')) ?>">Buka Kalkulator KPR Lengkap</a>
  </div>

  <?php if (empty($units)): ?>
    <div class="card card-body text-center" style="padding:56px 24px">
      <h3 style="font-family:var(--font-serif);margin:0 0 8px">Tidak ada unit yang cocok dengan filter</h3>
      <p class="text-muted mb-3">Silakan longgarkan filter harga, luas tanah, atau status untuk melihat kavling lainnya.</p>
      <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Tampilkan Semua Unit</a>
    </div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach ($units as $u):
        $st = unit_status_meta($u['status']);
        $wished = in_array((int)$u['id'], $wishlistIds, true);
      ?>
        <article class="card unit-card">
          <div class="unit-thumb">
            <img src="<?= e(base_url($u['gambar'])) ?>" alt="<?= e($u['tipe_rumah']) ?>">
            <div class="unit-thumb-badges">
              <span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
              <?php if (has_role('customer')): ?>
                <form method="POST" action="<?= e(route_url('wishlist_toggle')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="wish-btn <?= $wished ? 'active' : '' ?>" title="Wishlist"><?= $wished ? '♥' : '♡' ?></button>
                </form>
              <?php else: ?>
                <a class="wish-btn" href="<?= e(route_url('login', ['redirect' => route_url('unit_detail', ['id' => $u['id']])])) ?>" title="Masuk untuk Wishlist">♡</a>
              <?php endif; ?>
            </div>
            <span class="unit-code-chip"><?= e($u['kode_unit']) ?> · Blok <?= e($u['blok']) ?>/<?= e($u['nomor_kavling']) ?></span>
          </div>

          <div class="unit-body">
            <div class="unit-cluster"><?= e($u['nama_cluster']) ?></div>
            <h3 class="unit-title"><?= e($u['tipe_rumah']) ?></h3>
            <div class="unit-price"><?= e(rupiah($u['harga'])) ?></div>
            <div class="unit-bf">Booking Fee <?= e(rupiah($u['booking_fee'])) ?> · Hadap <?= e($u['arah_hadap']) ?></div>

            <?php if ($u['status'] === 'booked' && !empty($u['lock_expires_at'])): ?>
              <div class="countdown-pill mb-2" style="font-size:11.5px;padding:5px 10px">
                <span>Hold:</span> <span data-countdown="<?= e($u['lock_expires_at']) ?>">--:--</span>
              </div>
            <?php endif; ?>

            <div class="unit-specs">
              <span><strong><?= (int)$u['luas_tanah'] ?> m²</strong>LT</span>
              <span><strong><?= (int)$u['luas_bangunan'] ?> m²</strong>LB</span>
              <span><strong><?= (int)$u['kamar_tidur'] ?> KT</strong><?= (int)$u['jumlah_lantai'] ?> Lantai</span>
            </div>

            <div class="unit-actions">
              <a class="btn btn-primary btn-sm" style="flex:1" href="<?= e(route_url('unit_detail', ['id' => $u['id']])) ?>">
                <?= $u['status'] === 'tersedia' ? 'Detail & Booking' : 'Lihat Detail' ?>
              </a>
              <a class="btn btn-ghost btn-sm" href="<?= e(route_url('calculator', ['unit_id' => $u['id']])) ?>">KPR</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
