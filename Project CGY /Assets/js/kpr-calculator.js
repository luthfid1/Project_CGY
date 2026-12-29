/**
 * Kalkulator Simulasi KPR Realistis — Green Hill Taman Si Bolang
 * Memisahkan Booking Fee, Uang Muka (DP + cicilan 1x/3x/6x), Plafon Pinjaman,
 * serta estimasi biaya tambahan di luar harga rumah:
 *   - BPHTB = 5% × max(0, Harga - NPOPTKP)
 *   - AJB & Notaris (~1%)
 *   - Balik Nama / BBN (~0.5%, min Rp2.500.000)
 *   - Provisi Bank (~1% dari plafon)
 *   - Asuransi Jiwa & Kebakaran (~1.5% dari plafon)
 *   - Admin & Appraisal Bank
 */
(function () {
  const root = document.getElementById('kprCalculator');
  if (!root) return;

  const cfg = {
    npoptkp: parseFloat(root.dataset.npoptkp || '80000000'),
    bphtbRate: parseFloat(root.dataset.bphtb || '5') / 100,
    ajbRate: parseFloat(root.dataset.ajb || '1') / 100,
    bbnRate: parseFloat(root.dataset.bbn || '0.5') / 100,
    provisiRate: parseFloat(root.dataset.provisi || '1') / 100,
    asuransiRate: parseFloat(root.dataset.asuransi || '1.5') / 100,
    adminAppraisal: parseFloat(root.dataset.appraisal || '1500000'),
  };

  const elUnit     = document.getElementById('calcUnitSelect');
  const elHarga    = document.getElementById('calcHarga');
  const elBF       = document.getElementById('calcBookingFee');
  const elDpPct    = document.getElementById('calcDpPercent');
  const elDpPctOut = document.getElementById('calcDpPercentOut');
  const elDpInst   = document.getElementById('calcDpInstallments');
  const elTenor    = document.getElementById('calcTenor');
  const elTenorOut = document.getElementById('calcTenorOut');
  const elBunga    = document.getElementById('calcBunga');
  const elBungaOut = document.getElementById('calcBungaOut');

  const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
  const setText = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
  };

  function calcAnnuity(principal, annualPct, years) {
    const n = Math.max(1, years * 12);
    const r = (annualPct / 100) / 12;
    if (r <= 0) return principal / n;
    return principal * (r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
  }

  function updateDonut(dp, biaya, plafon) {
    const svg = document.getElementById('kprDonut');
    if (!svg) return;
    const total = Math.max(1, dp + biaya + plafon);
    const circ = 2 * Math.PI * 52;
    const pDp = (dp / total) * circ;
    const pBiaya = (biaya / total) * circ;
    const pPlafon = (plafon / total) * circ;

    const segPlafon = svg.querySelector('#segPlafon');
    const segDp = svg.querySelector('#segDp');
    const segBiaya = svg.querySelector('#segBiaya');
    if (segPlafon && segDp && segBiaya) {
      segPlafon.setAttribute('stroke-dasharray', `${pPlafon} ${circ}`);
      segPlafon.setAttribute('stroke-dashoffset', '0');

      segDp.setAttribute('stroke-dasharray', `${pDp} ${circ}`);
      segDp.setAttribute('stroke-dashoffset', String(-pPlafon));

      segBiaya.setAttribute('stroke-dasharray', `${pBiaya} ${circ}`);
      segBiaya.setAttribute('stroke-dashoffset', String(-(pPlafon + pDp)));
    }
  }

  function recalculate() {
    const harga = Math.max(0, parseFloat(elHarga?.value || '595000000'));
    const bookingFee = Math.max(0, parseFloat(elBF?.value || '2500000'));
    const dpPct = Math.max(5, Math.min(80, parseFloat(elDpPct?.value || '10')));
    const dpInst = Math.max(1, parseInt(elDpInst?.value || '3', 10));
    const tenor = Math.max(5, Math.min(25, parseInt(elTenor?.value || '15', 10)));
    const bunga = Math.max(0, parseFloat(elBunga?.value || '6.75'));

    if (elDpPctOut) elDpPctOut.textContent = `${dpPct}%`;
    if (elTenorOut) elTenorOut.textContent = `${tenor} Tahun`;
    if (elBungaOut) elBungaOut.textContent = `${bunga.toFixed(2)}%`;

    const totalDp = Math.round(harga * (dpPct / 100));
    const sisaDp = Math.max(0, totalDp - bookingFee);
    const cicilanDp = Math.round(sisaDp / dpInst);
    const plafon = Math.max(0, harga - totalDp);

    const cicilanBulanan = Math.round(calcAnnuity(plafon, bunga, tenor));
    const minIncome = Math.round(cicilanBulanan * 3); // Rasio DSR sehat ~33%

    // Estimasi bunga floating setelah promo (+3.5% dari bunga promo, maks 12%)
    const floatingRate = Math.min(12, bunga + 3.5);
    const cicilanFloating = Math.round(calcAnnuity(plafon, floatingRate, tenor));

    // Biaya tambahan di luar harga rumah
    const bphtb = Math.round(Math.max(0, harga - cfg.npoptkp) * cfg.bphtbRate);
    const ajb = Math.round(harga * cfg.ajbRate);
    const bbn = Math.round(Math.max(2500000, harga * cfg.bbnRate));
    const provisi = Math.round(plafon * cfg.provisiRate);
    const asuransi = Math.round(plafon * cfg.asuransiRate);
    const adminAppraisal = cfg.adminAppraisal;
    const totalBiayaTambahan = bphtb + ajb + bbn + provisi + asuransi + adminAppraisal;
    const totalCashAwal = totalDp + totalBiayaTambahan;

    setText('outCicilan', fmt(cicilanBulanan));
    setText('outCicilanSub', `Estimasi floating (${floatingRate.toFixed(2)}%): ${fmt(cicilanFloating)}/bln`);
    setText('outMinIncome', fmt(minIncome));
    setText('outHarga', fmt(harga));
    setText('outBookingFee', fmt(bookingFee));
    setText('outTotalDp', fmt(totalDp));
    setText('outSisaDp', fmt(sisaDp));
    setText('outCicilanDp', `${dpInst}x @ ${fmt(cicilanDp)}`);
    setText('outPlafon', fmt(plafon));
    setText('outBphtb', fmt(bphtb));
    setText('outAjb', fmt(ajb));
    setText('outBbn', fmt(bbn));
    setText('outProvisi', fmt(provisi));
    setText('outAsuransi', fmt(asuransi));
    setText('outAppraisal', fmt(adminAppraisal));
    setText('outBiayaTambahan', fmt(totalBiayaTambahan));
    setText('outTotalCashAwal', fmt(totalCashAwal));
    setText('outLegPlafon', fmt(plafon));
    setText('outLegDp', fmt(totalDp));
    setText('outLegBiaya', fmt(totalBiayaTambahan));

    updateDonut(totalDp, totalBiayaTambahan, plafon);
  }

  if (elUnit) {
    elUnit.addEventListener('change', () => {
      const opt = elUnit.options[elUnit.selectedIndex];
      if (opt && opt.dataset.harga) {
        if (elHarga) elHarga.value = opt.dataset.harga;
        if (elBF && opt.dataset.bf) elBF.value = opt.dataset.bf;
        if (elDpPct && opt.dataset.mindp) elDpPct.value = opt.dataset.mindp;
        recalculate();
      }
    });
  }

  [elHarga, elBF, elDpPct, elDpInst, elTenor, elBunga].forEach(el => {
    if (el) el.addEventListener('input', recalculate);
    if (el) el.addEventListener('change', recalculate);
  });

  recalculate();
})();
