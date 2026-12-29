<?php
$st = unit_status_meta($unit['status']);
$instOptions = array_map('intval', explode(',', $unit['dp_installment_options'] ?: '1,3,6'));
?>
<section class="section" style="padding-top:34px">
  <div class="container">
    <p class="text-sm text-muted mb-2">
      <a href="<?= e(route_url('home')) ?>">Beranda</a> /
      <a href="<?= e(route_url('catalog')) ?>">Katalog</a> /
      <strong><?= e($unit['kode_unit']) ?></strong>
    </p>

    <div class="detail-grid">
      <!-- LEFT: GALLERY + SPECS -->
      <div>
        <div class="detail-gallery mb-3">
          <img src="<?= e(base_url($unit['gambar'])) ?>" alt="<?= e($unit['tipe_rumah']) ?> <?= e($unit['kode_unit']) ?>">
        </div>

        <div class="card card-body mb-3">
          <div class="flex justify-between items-center flex-wrap gap-2 mb-2">
            <div>
              <span class="unit-cluster"><?= e($unit['nama_cluster']) ?></span>
              <h1 style="font-family:var(--font-serif);font-size:32px;margin:2px 0;color:var(--emerald-950)">
                <?= e($unit['tipe_rumah']) ?> — <?= e($unit['kode_unit']) ?>
              </h1>
            </div>
            <span class="badge <?= e($st['class']) ?>" style="font-size:13px;padding:7px 14px"><?= e($st['label']) ?></span>
          </div>
          <p class="text-muted" style="margin:0"><?= e($unit['deskripsi']) ?></p>

          <?php if ($unit['status'] === 'booked' && !empty($unit['lock_expires_at'])): ?>
            <div class="alert alert-warning mt-3 mb-0">
              <span>Unit ini sedang dalam status <strong>Booked / Hold</strong> oleh calon pembeli lain. Sisa waktu tunggu pembayaran: <strong data-countdown="<?= e($unit['lock_expires_at']) ?>">menghitung...</strong>. Jika melewati batas waktu tanpa pembayaran, unit otomatis tersedia kembali.</span>
            </div>
          <?php endif; ?>
        </div>

        <div class="card card-body mb-3">
          <h3 style="margin:0 0 14px;font-family:var(--font-serif)">Spesifikasi Teknis Kavling</h3>
          <table class="spec-table">
            <tr><td>Kode Unit / Blok</td><td><?= e($unit['kode_unit']) ?> (Blok <?= e($unit['blok']) ?> No. <?= e($unit['nomor_kavling']) ?>)</td></tr>
            <tr><td>Luas Tanah (LT) / Bangunan (LB)</td><td><?= (int)$unit['luas_tanah'] ?> m² / <?= (int)$unit['luas_bangunan'] ?> m²</td></tr>
            <tr><td>Kamar Tidur / Kamar Mandi</td><td><?= (int)$unit['kamar_tidur'] ?> KT / <?= (int)$unit['kamar_mandi'] ?> KM</td></tr>
            <tr><td>Jumlah Lantai / Carport</td><td><?= (int)$unit['jumlah_lantai'] ?> Lantai / <?= (int)$unit['carport'] ?> Mobil</td></tr>
            <tr><td>Arah Hadap</td><td><?= e($unit['arah_hadap']) ?></td></tr>
            <tr><td>Daya Listrik</td><td><?= e($unit['daya_listrik']) ?></td></tr>
            <tr><td>Sumber Air</td><td><?= e($unit['sumber_air']) ?></td></tr>
            <tr><td>Sertifikat &amp; Izin</td><td><?= e($unit['sertifikat']) ?></td></tr>
          </table>
          <?php if (!empty($unit['spesifikasi'])): ?>
            <p class="text-sm text-muted mt-2 mb-0"><strong>Material Bangunan:</strong> <?= e($unit['spesifikasi']) ?></p>
          <?php endif; ?>
        </div>

        <div class="card card-body">
          <div class="flex justify-between items-center flex-wrap gap-2 mb-2">
            <h3 style="margin:0;font-family:var(--font-serif)">Estimasi Rincian KPR Awal</h3>
            <a class="btn btn-outline btn-sm" href="<?= e(route_url('calculator', ['unit_id' => $unit['id']])) ?>">Ubah Simulasi Tenor &amp; DP</a>
          </div>
          <p class="text-xs text-muted mb-2">Asumsi DP <?= (float)$breakdown['dp_percent'] ?>%, tenor <?= (int)$breakdown['tenor_years'] ?> tahun, bunga promo <?= number_format($breakdown['bunga_tahunan'], 2) ?>% p.a. (Booking Fee mengurangi DP).</p>
          <table class="breakdown-table">
            <tr><td>Harga Jual Unit</td><td><?= e(rupiah($breakdown['harga'])) ?></td></tr>
            <tr><td>Booking Fee (Tanda Jadi)</td><td><?= e(rupiah($breakdown['booking_fee'])) ?></td></tr>
            <tr><td>Total Uang Muka / DP (<?= (float)$breakdown['dp_percent'] ?>%)</td><td><?= e(rupiah($breakdown['total_dp'])) ?></td></tr>
            <tr><td>Sisa DP (setelah potong Booking Fee)</td><td><?= e(rupiah($breakdown['sisa_dp'])) ?></td></tr>
            <tr><td>Plafon Pinjaman KPR</td><td><?= e(rupiah($breakdown['plafon'])) ?></td></tr>
            <tr><td>Estimasi Cicilan KPR / Bulan</td><td style="color:var(--emerald-900);font-size:16px"><?= e(rupiah($breakdown['cicilan_bulanan'])) ?></td></tr>
            <tr><td>Estimasi Biaya Tambahan (BPHTB, AJB, BBN, Provisi, Asuransi, Appraisal)</td><td><?= e(rupiah($breakdown['biaya_tambahan'])) ?></td></tr>
            <tr class="total-row"><td>Total Estimasi Dana Awal (DP + Biaya)</td><td><?= e(rupiah($breakdown['total_cash_awal'])) ?></td></tr>
          </table>
        </div>
      </div>

      <!-- RIGHT: STICKY BOOKING & SURVEY BOX -->
      <div class="sticky-box">
        <div class="booking-box mb-3">
          <div class="text-xs text-muted" style="text-transform:uppercase;font-weight:700;letter-spacing:.06em">Harga Kavling</div>
          <div class="price-highlight"><?= e(rupiah($unit['harga'])) ?></div>
          <p class="text-sm text-muted mb-3">
            Booking Fee: <strong><?= e(rupiah($unit['booking_fee'])) ?></strong> (mengurangi DP) · Lock <?= e($settings['booking_lock_hours'] ?? '24') ?> Jam
          </p>

          <?php if ($unit['status'] === 'tersedia'): ?>
            <?php if (has_role('customer')): ?>
              <form method="POST" action="<?= e(route_url('booking_create')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="unit_id" value="<?= (int)$unit['id'] ?>">

                <div class="form-group">
                  <label for="metode_bayar">Skema Pembayaran</label>
                  <select class="form-control" id="metode_bayar" name="metode_bayar">
                    <option value="kpr">KPR Bank Rekanan</option>
                    <option value="cash_bertahap">Cash Bertahap Developer</option>
                    <option value="cash_keras">Cash Keras</option>
                  </select>
                </div>

                <div class="form-grid">
                  <div class="form-group">
                    <label for="dp_percent">Uang Muka / DP (%)</label>
                    <input class="form-control" type="number" id="dp_percent" name="dp_percent" min="<?= (float)$unit['min_dp_percent'] ?>" max="80" step="1" value="<?= (float)$unit['min_dp_percent'] ?>">
                  </div>
                  <div class="form-group">
                    <label for="dp_installments">Cicilan DP</label>
                    <select class="form-control" id="dp_installments" name="dp_installments">
                      <?php foreach ($instOptions as $opt): ?>
                        <option value="<?= $opt ?>" <?= $opt === 3 ? 'selected' : '' ?>><?= $opt ?>x <?= $opt === 1 ? '(Lunas)' : '(Per bulan)' ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <div class="form-grid">
                  <div class="form-group">
                    <label for="tenor_years">Tenor KPR (Thn)</label>
                    <select class="form-control" id="tenor_years" name="tenor_years">
                      <?php foreach ([10, 15, 20, 25] as $ty): ?>
                        <option value="<?= $ty ?>" <?= $ty === 15 ? 'selected' : '' ?>><?= $ty ?> Tahun</option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="bank_name">Bank Pilihan (KPR)</label>
                    <select class="form-control" id="bank_name" name="bank_name">
                      <option value="Bank Mandiri">Bank Mandiri</option>
                      <option value="BCA">BCA</option>
                      <option value="BTN">BTN</option>
                      <option value="BRI">BRI</option>
                      <option value="BSI (Syariah)">BSI (Syariah)</option>
                    </select>
                  </div>
                </div>

                <div class="form-group">
                  <label for="catatan">Catatan Tambahan (Opsional)</label>
                  <textarea class="form-control" id="catatan" name="catatan" placeholder="Misal: Mohon info promo bunga fix bank rekanan..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Booking Unit Sekarang (Hold 24 Jam)</button>
                <p class="form-hint text-center mt-1 mb-0">Kode Booking unik akan dibuat otomatis &amp; agen Sales akan menghubungi Anda.</p>
              </form>
            <?php elseif (is_logged_in()): ?>
              <div class="alert alert-info mb-2">Anda sedang masuk sebagai <strong><?= e(ucfirst($user['role'])) ?></strong>. Pengajuan booking hanya untuk akun Calon Pembeli.</div>
            <?php else: ?>
              <a class="btn btn-primary btn-block btn-lg mb-2" href="<?= e(route_url('login', ['redirect' => route_url('unit_detail', ['id' => $unit['id']])])) ?>">Masuk / Daftar untuk Booking</a>
            <?php endif; ?>
          <?php else: ?>
            <button type="button" class="btn btn-ghost btn-block btn-lg mb-2" disabled>Unit Tidak Tersedia (<?= e($st['label']) ?>)</button>
          <?php endif; ?>

          <div class="flex gap-2 mt-2">
            <?php if (has_role('customer')): ?>
              <a class="btn btn-outline btn-sm" style="flex:1" href="<?= e(route_url('customer_surveys', ['unit_id' => $unit['id']])) ?>">Jadwalkan Survei</a>
              <form method="POST" action="<?= e(route_url('wishlist_toggle')) ?>" style="flex:1">
                <?= csrf_field() ?>
                <input type="hidden" name="unit_id" value="<?= (int)$unit['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm btn-block"><?= $isWishlisted ? '♥ Di Wishlist' : '♡ Simpan' ?></button>
              </form>
            <?php else: ?>
              <a class="btn btn-outline btn-sm" style="flex:1" href="<?= e(route_url('login', ['redirect' => route_url('customer_surveys', ['unit_id' => $unit['id']])])) ?>">Jadwalkan Survei</a>
              <a class="btn btn-wa btn-sm" style="flex:1" target="_blank" rel="noopener" href="<?= e(wa_link(APP_WA_OFFICE, 'Halo, saya tertarik dengan unit ' . $unit['kode_unit'] . ' (' . $unit['tipe_rumah'] . ') di ' . $unit['nama_cluster'] . '.')) ?>">Tanya WA</a>
            <?php endif; ?>
          </div>

          <div style="margin-top:18px;padding:12px 14px;background:var(--bg-subtle);border-radius:10px;font-size:12px;color:var(--text-secondary)">
            <strong>Kebijakan Pembatalan:</strong><br>
            • Batal sepihak pembeli: Booking Fee hangus.<br>
            • KPR ditolak resmi oleh bank: Refund <?= e($settings['refund_kpr_rejected_percent'] ?? '100') ?>%.
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($similarUnits)): ?>
      <div class="mt-4">
        <h2 class="section-title" style="font-size:26px">Unit Serupa di <?= e($unit['nama_cluster']) ?></h2>
        <div class="grid-3">
          <?php foreach ($similarUnits as $su): $sst = unit_status_meta($su['status']); ?>
            <article class="card unit-card">
              <div class="unit-thumb">
                <img src="<?= e(base_url($su['gambar'])) ?>" alt="<?= e($su['tipe_rumah']) ?>">
                <div class="unit-thumb-badges"><span class="badge <?= e($sst['class']) ?>"><?= e($sst['label']) ?></span></div>
                <span class="unit-code-chip"><?= e($su['kode_unit']) ?></span>
              </div>
              <div class="unit-body">
                <h3 class="unit-title"><?= e($su['tipe_rumah']) ?></h3>
                <div class="unit-price"><?= e(rupiah($su['harga'])) ?></div>
                <div class="unit-actions mt-2">
                  <a class="btn btn-outline btn-sm btn-block" href="<?= e(route_url('unit_detail', ['id' => $su['id']])) ?>">Lihat Detail</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
