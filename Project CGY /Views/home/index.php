<!-- HERO SECTION -->
<section class="hero">
  <div class="hero-media" style="background-image:url('<?= e(asset_url('img/hero.jpg')) ?>')"></div>
  <div class="hero-overlay"></div>
  <div class="container hero-content">
    <div class="hero-badge">Ngamprah · Kab. Bandung Barat, Jawa Barat</div>
    <h1 class="hero-title">Hunian Tropis Sejuk dengan Panorama Pesawahan</h1>
    <p class="hero-subtitle">
      Temukan rumah impian di <strong>Green Hill Taman Si Bolang</strong>. Sistem pemesanan transparan dengan proteksi <em>anti double-booking</em> 24 jam, skema DP fleksibel 3x–6x, serta kalkulator KPR realistis hingga biaya legalitas.
    </p>
    <div class="hero-cta">
      <a class="btn btn-gold btn-lg" href="<?= e(route_url('catalog')) ?>">Jelajahi Katalog Unit</a>
      <a class="btn btn-outline-light btn-lg" href="<?= e(route_url('calculator')) ?>">Simulasi KPR Realistis</a>
      <a class="btn btn-outline-light btn-lg" href="<?= e(is_logged_in() && has_role('customer') ? route_url('customer_surveys') : route_url('login', ['redirect' => route_url('customer_surveys')])) ?>">Jadwalkan Survei</a>
    </div>
  </div>
</section>

<!-- STATS STRIP -->
<div class="container hero-stats-wrap">
  <div class="hero-stats">
    <div class="hero-stat">
      <strong><?= (int)($stats['tersedia'] ?? 0) ?> / <?= (int)($stats['total'] ?? 0) ?></strong>
      <span>Kavling Tersedia Saat Ini</span>
    </div>
    <div class="hero-stat">
      <strong><?= e(rupiah_short($stats['min_harga'] ?? 415000000)) ?></strong>
      <span>Harga Mulai (SHM &amp; PBG)</span>
    </div>
    <div class="hero-stat">
      <strong>12 Menit</strong>
      <span>Ke Stasiun Whoosh &amp; Tol Padalarang</span>
    </div>
    <div class="hero-stat">
      <strong><?= e($settings['booking_lock_hours'] ?? '24') ?> Jam</strong>
      <span>Proteksi Lock Unit Anti Double-Booking</span>
    </div>
  </div>
</div>

<!-- CLUSTER KAWASAN -->
<section class="section">
  <div class="container">
    <div class="section-header center">
      <span class="eyebrow">Pilihan Cluster</span>
      <h2 class="section-title">Tiga Karakter Kawasan, Satu Harmoni Hijau</h2>
      <p class="section-desc">Setiap cluster dirancang dengan row jalan lebar, resapan air alami, dan nominal Booking Fee terpisah yang langsung mengurangi total Uang Muka (DP).</p>
    </div>

    <div class="grid-3">
      <?php foreach ($clusters as $cl): ?>
        <article class="card">
          <div class="unit-thumb">
            <img src="<?= e(base_url($cl['gambar'])) ?>" alt="<?= e($cl['nama_cluster']) ?>">
            <div class="unit-thumb-badges">
              <span class="badge badge-available"><?= (int)$cl['available_units'] ?> Unit Tersedia</span>
              <span class="badge badge-muted"><?= e($cl['kode_cluster']) ?></span>
            </div>
          </div>
          <div class="card-body">
            <span class="unit-cluster">Mulai <?= e(rupiah_short($cl['min_price'] ?? 0)) ?></span>
            <h3 class="unit-title" style="margin-top:6px"><?= e($cl['nama_cluster']) ?></h3>
            <p class="text-sm text-muted" style="margin:0 0 12px"><?= e($cl['tagline']) ?></p>
            <p class="text-xs" style="margin:0 0 16px;padding:10px 12px;background:var(--emerald-50);border-radius:8px;color:var(--emerald-900)">
              <strong>Booking Fee: <?= e(rupiah($cl['default_booking_fee'])) ?></strong> (mengurangi DP)
            </p>
            <a class="btn btn-outline btn-sm btn-block" href="<?= e(route_url('catalog', ['cluster_id' => $cl['id']])) ?>">Lihat Kavling di Cluster Ini</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FEATURED UNITS -->
<section class="section section-alt">
  <div class="container">
    <div class="flex justify-between items-center flex-wrap gap-3 mb-3">
      <div>
        <span class="eyebrow">Listing Pilihan</span>
        <h2 class="section-title mb-0">Unit Rumah Unggulan</h2>
      </div>
      <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Lihat Semua Unit &rarr;</a>
    </div>

    <div class="grid-3">
      <?php foreach ($featuredUnits as $u):
        $st = unit_status_meta($u['status']);
        $wished = in_array((int)$u['id'], $wishlistIds, true);
      ?>
        <article class="card unit-card">
          <div class="unit-thumb">
            <img src="<?= e(base_url($u['gambar'])) ?>" alt="<?= e($u['tipe_rumah']) ?> <?= e($u['kode_unit']) ?>">
            <div class="unit-thumb-badges">
              <span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
              <?php if (has_role('customer')): ?>
                <form method="POST" action="<?= e(route_url('wishlist_toggle')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="wish-btn <?= $wished ? 'active' : '' ?>" title="<?= $wished ? 'Hapus dari Wishlist' : 'Simpan ke Wishlist' ?>">
                    <?= $wished ? '♥' : '♡' ?>
                  </button>
                </form>
              <?php else: ?>
                <a class="wish-btn" href="<?= e(route_url('login', ['redirect' => route_url('unit_detail', ['id' => $u['id']])])) ?>" title="Masuk untuk menyimpan Wishlist">♡</a>
              <?php endif; ?>
            </div>
            <span class="unit-code-chip"><?= e($u['kode_unit']) ?> · Blok <?= e($u['blok']) ?>/<?= e($u['nomor_kavling']) ?></span>
          </div>

          <div class="unit-body">
            <div class="unit-cluster"><?= e($u['nama_cluster']) ?></div>
            <h3 class="unit-title"><?= e($u['tipe_rumah']) ?></h3>
            <div class="unit-price"><?= e(rupiah($u['harga'])) ?></div>
            <div class="unit-bf">Booking Fee <?= e(rupiah($u['booking_fee'])) ?> · DP mulai <?= (float)$u['min_dp_percent'] ?>% (cicil 3x/6x)</div>

            <div class="unit-specs">
              <span><strong><?= (int)$u['luas_tanah'] ?> m²</strong>Luas Tanah</span>
              <span><strong><?= (int)$u['luas_bangunan'] ?> m²</strong>Bangunan</span>
              <span><strong><?= (int)$u['kamar_tidur'] ?> KT / <?= (int)$u['kamar_mandi'] ?> KM</strong>Kamar</span>
            </div>

            <div class="unit-actions">
              <a class="btn btn-primary btn-sm" style="flex:1" href="<?= e(route_url('unit_detail', ['id' => $u['id']])) ?>">
                <?= $u['status'] === 'tersedia' ? 'Detail & Booking' : 'Lihat Detail' ?>
              </a>
              <a class="btn btn-ghost btn-sm" href="<?= e(route_url('calculator', ['unit_id' => $u['id']])) ?>" title="Simulasi KPR">KPR</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- KEUNGGULAN BISNIS & LOKASI -->
<section class="section" id="fasilitas">
  <div class="container">
    <div class="split-grid">
      <div class="facility-img">
        <img src="<?= e(asset_url('img/central-park.jpg')) ?>" alt="Taman Si Bolang Central Park dan Jogging Track">
      </div>
      <div>
        <span class="eyebrow">Fasilitas &amp; Gaya Hidup</span>
        <h2 class="section-title">Ruang Terbuka Hijau untuk Keluarga Tumbuh Bersama</h2>
        <p class="section-desc">Berada di dataran tinggi Ngamprah yang sejuk dan bebas banjir, setiap pagi Anda disambut kabut tipis perbukitan serta taman tematik seluas ribuan meter persegi.</p>
        <ul class="check-list">
          <li><strong>Taman Si Bolang Central Park:</strong> Jogging track batu alam, gazebo keluarga, dan playground anak.</li>
          <li><strong>Keamanan Terpadu:</strong> One-Gate System, CCTV 24 jam, dan kartu akses penghuni.</li>
          <li><strong>Clubhouse &amp; Lounge View:</strong> Ruang temu warga menghadap panorama perbukitan Bandung Barat.</li>
          <li><strong>Infrastruktur Modern:</strong> Row jalan lebar 8m, air artesis &amp; PDAM, serta jaringan fiber optic siap pakai.</li>
        </ul>
      </div>
    </div>

    <div class="proximity-grid">
      <div class="prox-card">
        <strong>12 Menit</strong>
        <span>Stasiun Kereta Cepat Whoosh Padalarang</span>
      </div>
      <div class="prox-card">
        <strong>10 Menit</strong>
        <span>Gerbang Tol Padalarang (Purbaleunyi)</span>
      </div>
      <div class="prox-card">
        <strong>8 Menit</strong>
        <span>Kantor Pemkab Bandung Barat</span>
      </div>
      <div class="prox-card">
        <strong>15 Menit</strong>
        <span>Kota Baru Parahyangan &amp; RS Cahya Kawaluyan</span>
      </div>
    </div>
  </div>
</section>

<!-- ALUR PEMBELIAN 7 TAHAP -->
<section class="section section-dark" id="alur-pembelian">
  <div class="container">
    <div class="section-header center">
      <span class="eyebrow">Standar Developer Properti</span>
      <h2 class="section-title">7 Tahapan Pembelian yang Transparan &amp; Realistis</h2>
      <p class="section-desc">Setiap langkah tercatat di database dan dapat dipantau real-time dari dashboard Calon Pembeli, Sales, hingga Admin.</p>
    </div>

    <div class="pipeline-grid">
      <div class="pipeline-item">
        <div class="pipeline-num">1</div>
        <h4>Survei Lokasi</h4>
        <p>Pilih jadwal kunjungan sesuai jam operasional &amp; terhubung ke Sales.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">2</div>
        <h4>Booking Fee</h4>
        <p>Unit otomatis di-Lock 24 jam agar tidak terjadi double-booking.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">3</div>
        <h4>Pemberkasan</h4>
        <p>Unggah KTP, NPWP, KK, Slip Gaji &amp; Rekening Koran online.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">4</div>
        <h4>SLIK OJK</h4>
        <p>Verifikasi riwayat kredit / BI Checking oleh bank rekanan.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">5</div>
        <h4>SP3K Bank</h4>
        <p>Surat persetujuan plafon KPR resmi terbit dari bank.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">6</div>
        <h4>Akad / PPJB</h4>
        <p>Pelunasan DP &amp; penandatanganan akad bersama Notaris/PPAT.</p>
      </div>
      <div class="pipeline-item">
        <div class="pipeline-num">7</div>
        <h4>BAST Kunci</h4>
        <p>Serah terima kunci rumah baru di Green Hill Taman Si Bolang.</p>
      </div>
    </div>

    <div class="grid-3 mt-4">
      <div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);border-radius:14px;padding:20px">
        <h4 style="margin:0 0 6px;color:var(--gold-400)">Anti Double-Booking</h4>
        <p class="text-sm" style="margin:0;color:#c7d7cf">Transaksi database row-lock (<code>FOR UPDATE</code>) menjamin satu kavling hanya dapat di-booking satu pembeli pada satu waktu.</p>
      </div>
      <div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);border-radius:14px;padding:20px">
        <h4 style="margin:0 0 6px;color:var(--gold-400)">Kebijakan Refund Jelas</h4>
        <p class="text-sm" style="margin:0;color:#c7d7cf">Batal sepihak oleh pembeli: Booking Fee hangus. KPR ditolak resmi oleh bank: Refund <?= e($settings['refund_kpr_rejected_percent'] ?? '100') ?>% tercatat rapi.</p>
      </div>
      <div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);border-radius:14px;padding:20px">
        <h4 style="margin:0 0 6px;color:var(--gold-400)">Lead Round-Robin Adil</h4>
        <p class="text-sm" style="margin:0;color:#c7d7cf">Setiap survei &amp; booking otomatis ditugaskan ke agen sales aktif secara bergiliran sehingga respons cepat &amp; tidak tumpang tindih.</p>
      </div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section" id="faq">
  <div class="container">
    <div class="section-header center">
      <span class="eyebrow">Pertanyaan Umum</span>
      <h2 class="section-title">Hal yang Sering Ditanyakan Calon Pembeli</h2>
    </div>

    <div class="faq-list">
      <?php foreach ($faqs as $i => $faq): ?>
        <div class="faq-item <?= $i === 0 ? 'open' : '' ?>">
          <button type="button" class="faq-q">
            <span><?= e($faq['question']) ?></span>
            <span class="faq-icon">+</span>
          </button>
          <div class="faq-a"><?= e($faq['answer']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<section class="section" style="padding-top:0">
  <div class="container">
    <div style="background:linear-gradient(125deg, var(--emerald-900), var(--emerald-700));border-radius:var(--radius-xl);padding:48px 40px;color:#fff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:24px;box-shadow:var(--shadow-lg)">
      <div style="max-width:580px">
        <h2 style="font-family:var(--font-serif);font-size:32px;margin:0 0 10px">Siap Melihat Langsung Suasana Green Hill?</h2>
        <p style="margin:0;color:#d6e6dd">Daftar akun gratis untuk menjadwalkan kunjungan lokasi, menghitung estimasi biaya KPR lengkap, dan mengamankan kavling favorit Anda hari ini.</p>
      </div>
      <div class="flex gap-2 flex-wrap">
        <a class="btn btn-gold btn-lg" href="<?= e(route_url('register')) ?>">Daftar Calon Pembeli</a>
        <a class="btn btn-outline-light btn-lg" href="<?= e(route_url('catalog')) ?>">Cek Unit Tersedia</a>
      </div>
    </div>
  </div>
</section>
