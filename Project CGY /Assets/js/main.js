/**
 * Green Hill Taman Si Bolang — Interaksi UI Global
 */
document.addEventListener('DOMContentLoaded', () => {
  // Sticky header shadow
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 16);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Mobile nav toggle (public)
  const navToggle = document.querySelector('[data-nav-toggle]');
  if (navToggle && header) {
    navToggle.addEventListener('click', () => {
      header.classList.toggle('menu-open');
    });
  }

  // Mobile sidebar toggle (dashboard)
  const sideToggle = document.querySelector('[data-sidebar-toggle]');
  const sidebar = document.querySelector('.dash-sidebar');
  if (sideToggle && sidebar) {
    sideToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  // FAQ Accordion
  document.querySelectorAll('.faq-q').forEach(btn => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.faq-item');
      const wasOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach(el => el.classList.remove('open'));
      if (!wasOpen) item.classList.add('open');
    });
  });

  // Alert close & auto-dismiss
  document.querySelectorAll('.alert-close').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });
  document.querySelectorAll('.flash-container .alert').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .35s ease, transform .35s ease';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-8px)';
      setTimeout(() => el.remove(), 360);
    }, 5500);
  });

  // Live 24-hour Lock Expiration Countdown Timer
  const countdowns = document.querySelectorAll('[data-countdown]');
  if (countdowns.length > 0) {
    const updateCountdowns = () => {
      const now = Date.now();
      countdowns.forEach(el => {
        const target = new Date(el.dataset.countdown.replace(' ', 'T') + '+07:00').getTime();
        const diff = target - now;
        if (isNaN(target)) return;
        if (diff <= 0) {
          el.textContent = 'Waktu habis — akan dilepas otomatis';
          return;
        }
        const h = Math.floor(diff / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        const pad = n => String(n).padStart(2, '0');
        el.textContent = `${pad(h)} jam : ${pad(m)} mnt : ${pad(s)} dtk`;
      });
    };
    updateCountdowns();
    setInterval(updateCountdowns, 1000);
  }

  // Konfirmasi hapus/aksi destruktif
  document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => {
      if (!confirm(form.dataset.confirm || 'Apakah Anda yakin melanjutkan tindakan ini?')) {
        e.preventDefault();
      }
    });
  });

  // File upload size preview & validasi cepat client-side (2MB)
  document.querySelectorAll('input[type="file"][data-max-mb]').forEach(input => {
    input.addEventListener('change', () => {
      const maxBytes = parseFloat(input.dataset.maxMb || '2') * 1024 * 1024;
      const file = input.files?.[0];
      if (!file) return;
      if (file.size > maxBytes) {
        alert(`Ukuran file "${file.name}" melebihi batas maksimal ${input.dataset.maxMb} MB.`);
        input.value = '';
      }
    });
  });
});
