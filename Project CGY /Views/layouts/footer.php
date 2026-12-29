</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand" style="color:#fff;margin-bottom:14px">
          <span class="brand-mark">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
          </span>
          <span class="brand-text">
            <strong style="color:#fff">Green Hill</strong>
            <span style="color:#d9b569">Taman Si Bolang</span>
          </span>
        </div>
        <p class="text-sm" style="margin:0 0 14px;color:#b2c4ba">
          Kawasan hunian modern tropis di perbukitan sejuk Ngamprah, Kabupaten Bandung Barat. Legalitas SHM &amp; PBG lengkap, dikelola oleh <?= e($settings['company_name'] ?? 'PT Green Hill Si Bolang Propertindo') ?>.
        </p>
        <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link(APP_WA_OFFICE, 'Halo Tim Marketing Green Hill Taman Si Bolang, saya ingin informasi lebih lanjut mengenai unit rumah.')) ?>">
          Chat Marketing via WhatsApp
        </a>
      </div>

      <div>
        <h4>Navigasi</h4>
        <ul class="footer-links">
          <li><a href="<?= e(route_url('home')) ?>">Beranda</a></li>
          <li><a href="<?= e(route_url('catalog')) ?>">Katalog Kavling &amp; Harga</a></li>
          <li><a href="<?= e(route_url('calculator')) ?>">Kalkulator KPR Realistis</a></li>
          <li><a href="<?= e(route_url('home')) ?>#alur-pembelian">Alur Pembelian</a></li>
          <li><a href="<?= e(route_url('home')) ?>#faq">Pertanyaan Umum (FAQ)</a></li>
        </ul>
      </div>

      <div>
        <h4>Layanan Pembeli</h4>
        <ul class="footer-links">
          <li><a href="<?= e(route_url('customer_surveys')) ?>">Jadwalkan Survei Lokasi</a></li>
          <li><a href="<?= e(route_url('customer_bookings')) ?>">Status Booking &amp; Lock Unit</a></li>
          <li><a href="<?= e(route_url('customer_documents')) ?>">Portal Pemberkasan KPR</a></li>
          <li><a href="<?= e(route_url('login')) ?>">Portal Sales &amp; Admin</a></li>
        </ul>
      </div>

      <div>
        <h4>Marketing Gallery</h4>
        <p class="text-sm" style="margin:0 0 8px"><?= e(APP_LOCATION) ?></p>
        <p class="text-sm" style="margin:0 0 6px">Telp / WA: <strong><?= e(APP_PHONE) ?></strong></p>
        <p class="text-sm" style="margin:0 0 6px">Email: <?= e(APP_EMAIL) ?></p>
        <p class="text-sm" style="margin:0;color:#d9b569">Jam Kunjungan: <?= e($settings['survey_open_hour'] ?? '09:00') ?> – <?= e($settings['survey_close_hour'] ?? '16:00') ?> WIB</p>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Ngamprah, Jawa Barat.</span>
      <span>Sistem Informasi Penjualan Properti · MVC + Switch-Case Router</span>
    </div>
  </div>
</footer>

<script src="<?= e(asset_url('js/main.js')) ?>"></script>
<?php if (!empty($loadKprScript)): ?>
<script src="<?= e(asset_url('js/kpr-calculator.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
