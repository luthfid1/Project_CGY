<?php
$loadKprScript = true;
$defHarga = (float)($selectedUnit['harga'] ?? 595000000);
$defBF = (float)($selectedUnit['booking_fee'] ?? 3500000);
$defDp = (float)($selectedUnit['min_dp_percent'] ?? 10);
$defBunga = (float)($settings['default_kpr_interest'] ?? 6.75);
$defTenor = (int)($settings['default_kpr_tenor'] ?? 15);
?>
<section class="page-hero-bar">
  <div class="container">
    <h1>Kalkulator Simulasi KPR Realistis</h1>
    <p>Hitung bukan hanya cicilan pokok + bunga, tetapi juga Booking Fee, cicilan DP 3x/6x, BPHTB, AJB/Notaris, Balik Nama, Provisi, Asuransi, dan Appraisal Bank.</p>
  </div>
</section>

<section class="section" style="padding-top:36px">
  <div class="container">
    <div id="kprCalculator"
      class="calc-layout"
      data-npoptkp="<?= e($settings['npoptkp_amount'] ?? '80000000') ?>"
      data-bphtb="<?= e($settings['bphtb_percent'] ?? '5') ?>"
      data-ajb="<?= e($settings['ajb_notaris_percent'] ?? '1') ?>"
      data-bbn="<?= e($settings['bbn_percent'] ?? '0.5') ?>"
      data-provisi="<?= e($settings['provisi_percent'] ?? '1') ?>"
      data-asuransi="<?= e($settings['asuransi_percent'] ?? '1.5') ?>"
      data-appraisal="<?= e($settings['admin_appraisal_amount'] ?? '1500000') ?>">

      <!-- INPUTS -->
      <div class="calc-card">
        <h2 style="font-family:var(--font-serif);font-size:22px;margin:0 0 18px">Parameter Simulasi</h2>

        <div class="form-group">
          <label for="calcUnitSelect">Pilih Kavling Green Hill (Opsional)</label>
          <select class="form-control" id="calcUnitSelect">
            <?php foreach ($units as $u): ?>
              <option value="<?= (int)$u['id'] ?>"
                data-harga="<?= (float)$u['harga'] ?>"
                data-bf="<?= (float)$u['booking_fee'] ?>"
                data-mindp="<?= (float)$u['min_dp_percent'] ?>"
                <?= ($selectedUnit && (int)$selectedUnit['id'] === (int)$u['id']) ? 'selected' : '' ?>>
                <?= e($u['kode_unit']) ?> — <?= e($u['tipe_rumah']) ?> (<?= e($u['nama_cluster']) ?>) · <?= e(rupiah($u['harga'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="calcHarga">Harga Rumah (Rp)</label>
            <input class="form-control" type="number" id="calcHarga" value="<?= (int)$defHarga ?>" step="5000000">
          </div>
          <div class="form-group">
            <label for="calcBookingFee">Booking Fee / Tanda Jadi (Rp)</label>
            <input class="form-control" type="number" id="calcBookingFee" value="<?= (int)$defBF ?>" step="500000">
            <span class="form-hint">Mengurangi total Uang Muka (DP)</span>
          </div>
        </div>

        <div class="form-group">
          <div class="range-row">
            <label for="calcDpPercent">Persentase Uang Muka (DP)</label>
            <strong id="calcDpPercentOut"><?= $defDp ?>%</strong>
          </div>
          <input type="range" id="calcDpPercent" min="5" max="50" step="1" value="<?= (int)$defDp ?>">
        </div>

        <div class="form-group">
          <label for="calcDpInstallments">Skema Cicilan Sisa DP (Developer)</label>
          <select class="form-control" id="calcDpInstallments">
            <option value="1">1x Pembayaran (Lunas sebelum Akad)</option>
            <option value="3" selected>Cicil 3x Bulanan</option>
            <option value="6">Cicil 6x Bulanan</option>
          </select>
        </div>

        <div class="form-group">
          <div class="range-row">
            <label for="calcTenor">Tenor Pinjaman KPR</label>
            <strong id="calcTenorOut"><?= $defTenor ?> Tahun</strong>
          </div>
          <input type="range" id="calcTenor" min="5" max="25" step="1" value="<?= $defTenor ?>">
        </div>

        <div class="form-group mb-0">
          <div class="range-row">
            <label for="calcBunga">Suku Bunga Promo Fix (per tahun)</label>
            <strong id="calcBungaOut"><?= number_format($defBunga, 2) ?>%</strong>
          </div>
          <input type="range" id="calcBunga" min="3.5" max="12" step="0.25" value="<?= $defBunga ?>">
        </div>
      </div>

      <!-- OUTPUTS -->
      <div class="calc-card">
        <div class="calc-summary-hero">
          <span>Estimasi Cicilan KPR per Bulan (Bunga Fix)</span>
          <div class="big-num" id="outCicilan">Rp0</div>
          <div class="text-xs" id="outCicilanSub" style="color:#d6e4dd">Estimasi floating: Rp0/bln</div>
          <div class="text-xs mt-1" style="color:#f6d994">Rekomendasi min. penghasilan (DSR 33%): <strong id="outMinIncome">Rp0</strong>/bln</div>
        </div>

        <div class="donut-wrap">
          <svg id="kprDonut" width="136" height="136" viewBox="0 0 136 136" style="transform:rotate(-90deg);flex-shrink:0">
            <circle cx="68" cy="68" r="52" fill="none" stroke="#efece4" stroke-width="20"/>
            <circle id="segPlafon" cx="68" cy="68" r="52" fill="none" stroke="#163a2c" stroke-width="20"/>
            <circle id="segDp" cx="68" cy="68" r="52" fill="none" stroke="#c49a45" stroke-width="20"/>
            <circle id="segBiaya" cx="68" cy="68" r="52" fill="none" stroke="#4f9b7c" stroke-width="20"/>
          </svg>
          <div class="donut-legend">
            <div><span class="legend-dot" style="background:#163a2c"></span>Plafon KPR: <strong id="outLegPlafon">Rp0</strong></div>
            <div><span class="legend-dot" style="background:#c49a45"></span>Total DP (inc. BF): <strong id="outLegDp">Rp0</strong></div>
            <div><span class="legend-dot" style="background:#4f9b7c"></span>Biaya Legalitas &amp; Bank: <strong id="outLegBiaya">Rp0</strong></div>
          </div>
        </div>

        <h3 style="font-size:15px;margin:16px 0 6px;color:var(--emerald-950)">1. Skema Pembayaran Harga Rumah</h3>
        <table class="breakdown-table">
          <tr><td>Harga Rumah</td><td id="outHarga">Rp0</td></tr>
          <tr><td>Booking Fee (Tanda Jadi)</td><td id="outBookingFee">Rp0</td></tr>
          <tr><td>Total Uang Muka / DP</td><td id="outTotalDp">Rp0</td></tr>
          <tr><td>Sisa DP (setelah dikurangi Booking Fee)</td><td id="outSisaDp">Rp0</td></tr>
          <tr><td>Rencana Cicilan Sisa DP</td><td id="outCicilanDp">-</td></tr>
          <tr><td>Plafon Pinjaman KPR</td><td id="outPlafon">Rp0</td></tr>
        </table>

        <h3 style="font-size:15px;margin:20px 0 6px;color:var(--emerald-950)">2. Estimasi Biaya Tambahan di Luar Harga</h3>
        <table class="breakdown-table">
          <tr><td>BPHTB (<?= e($settings['bphtb_percent'] ?? '5') ?>% × [Harga − NPOPTKP <?= e(rupiah_short($settings['npoptkp_amount'] ?? 80000000)) ?>])</td><td id="outBphtb">Rp0</td></tr>
          <tr><td>Biaya AJB &amp; Notaris (~<?= e($settings['ajb_notaris_percent'] ?? '1') ?>%)</td><td id="outAjb">Rp0</td></tr>
          <tr><td>Biaya Balik Nama &amp; PNBP (~<?= e($settings['bbn_percent'] ?? '0.5') ?>%)</td><td id="outBbn">Rp0</td></tr>
          <tr><td>Biaya Provisi Bank (~<?= e($settings['provisi_percent'] ?? '1') ?>% dari Plafon)</td><td id="outProvisi">Rp0</td></tr>
          <tr><td>Asuransi Jiwa &amp; Kebakaran (~<?= e($settings['asuransi_percent'] ?? '1.5') ?>% dari Plafon)</td><td id="outAsuransi">Rp0</td></tr>
          <tr><td>Admin &amp; Appraisal Bank</td><td id="outAppraisal">Rp0</td></tr>
          <tr><td>Subtotal Biaya Legalitas &amp; Bank</td><td id="outBiayaTambahan">Rp0</td></tr>
          <tr class="total-row"><td>Total Cash Awal Disiapkan (DP + Biaya)</td><td id="outTotalCashAwal">Rp0</td></tr>
        </table>

        <p class="form-hint mt-2 mb-0">
          *Simulasi bersifat estimasi realistis berdasarkan ketentuan NPOPTKP Kab. Bandung Barat (UU HKPD). Besaran final asuransi, provisi, dan suku bunga mengikuti keputusan bank pemberi KPR pada saat SP3K terbit.
        </p>

        <div class="flex gap-2 mt-3 flex-wrap">
          <a class="btn btn-primary" href="<?= e(route_url('catalog')) ?>">Pilih Unit untuk Booking</a>
          <button type="button" class="btn btn-ghost" onclick="window.print()">Cetak Simulasi</button>
        </div>
      </div>
    </div>
  </div>
</section>
