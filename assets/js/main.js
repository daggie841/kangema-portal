/* Kangema High School — shared front-end behaviour
   Charts are fed with real data from the database via data-* attributes
   rendered by PHP, so no numbers are hardcoded here. */
document.addEventListener('DOMContentLoaded', function () {

  /* ---- Mobile nav toggle ---- */
  var navToggle = document.querySelector('.nav-toggle');
  var mainNav = document.querySelector('.main-nav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', mainNav.classList.contains('open'));
    });
  }

  /* ---- Admin sidebar toggle (mobile) ---- */
  var sidebarToggle = document.querySelector('.admin-sidebar-toggle');
  var sidebar = document.querySelector('.admin-sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }

  /* ---- Gallery filter + lightbox ---- */
  var chips = document.querySelectorAll('.filter-chip');
  var items = document.querySelectorAll('.gallery-item');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      var cat = chip.dataset.filter;
      items.forEach(function (item) {
        var show = cat === 'all' || item.dataset.category === cat;
        item.style.display = show ? '' : 'none';
      });
    });
  });

  var lightbox = document.querySelector('.lightbox');
  if (lightbox) {
    var lightboxImg = lightbox.querySelector('img');
    var lightboxCaption = lightbox.querySelector('.lightbox-caption');
    items.forEach(function (item) {
      item.addEventListener('click', function () {
        var img = item.querySelector('img');
        lightboxImg.src = img.src;
        lightboxImg.alt = img.alt;
        if (lightboxCaption) lightboxCaption.textContent = img.alt;
        lightbox.classList.add('open');
      });
    });
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox || e.target.closest('.lightbox-close')) {
        lightbox.classList.remove('open');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') lightbox.classList.remove('open');
    });
  }

  /* ---- Confirm before destructive admin actions ---- */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.dataset.confirm || 'Are you sure?')) {
        e.preventDefault();
      }
    });
  });

  /* ---- Admissions form: result slip only applies to transfers ---- */
  var typeRadios = document.querySelectorAll('input[name="enquiry_type"]');
  var slipField = document.getElementById('result-slip-field');
  var slipInput = document.getElementById('e-result-slip');
  if (typeRadios.length && slipField && slipInput) {
    var syncSlip = function () {
      var checked = document.querySelector('input[name="enquiry_type"]:checked');
      var transfer = checked && checked.value === 'transfer';
      slipField.style.display = transfer ? '' : 'none';
      slipInput.required = !!transfer;
      if (!transfer) slipInput.value = '';
    };
    typeRadios.forEach(function (r) { r.addEventListener('change', syncSlip); });
    syncSlip();
  }

  /* ---- Password visibility toggles ---- */
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', String(show));
      input.focus({ preventScroll: true });
    });
  });

  /* ---- Image preview on file inputs ---- */
  document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = document.querySelector(input.dataset.preview);
      if (target && input.files && input.files[0]) {
        target.src = URL.createObjectURL(input.files[0]);
        target.style.display = 'block';
      }
    });
  });

  /* ---- Chart.js: reads data from data-chart-* attributes rendered by PHP ---- */
  var rootStyles = getComputedStyle(document.documentElement);
  var chartColors = {
    primary: rootStyles.getPropertyValue('--color-primary').trim(),
    accent: rootStyles.getPropertyValue('--color-accent').trim(),
    navy: rootStyles.getPropertyValue('--color-navy').trim(),
    border: rootStyles.getPropertyValue('--color-border').trim(),
    textMuted: rootStyles.getPropertyValue('--color-text-muted').trim()
  };

  function parseData(el, attr) {
    try { return JSON.parse(el.dataset[attr] || '[]'); } catch (e) { return []; }
  }

  document.querySelectorAll('[data-chart="line"]').forEach(function (el) {
    if (!window.Chart) return;
    new Chart(el, {
      type: 'line',
      data: {
        labels: parseData(el, 'labels'),
        datasets: [{
          label: el.dataset.label || '',
          data: parseData(el, 'values'),
          borderColor: chartColors.primary,
          backgroundColor: chartColors.primary + '22',
          tension: 0.35, fill: true, borderWidth: 3,
          pointBackgroundColor: chartColors.accent, pointRadius: 5
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: chartColors.border }, ticks: { color: chartColors.textMuted } },
          x: { grid: { display: false }, ticks: { color: chartColors.textMuted } }
        }
      }
    });
  });

  document.querySelectorAll('[data-chart="bar"]').forEach(function (el) {
    if (!window.Chart) return;
    var color = el.dataset.color === 'navy' ? chartColors.navy : chartColors.accent;
    new Chart(el, {
      type: 'bar',
      data: {
        labels: parseData(el, 'labels'),
        datasets: [{ label: el.dataset.label || '', data: parseData(el, 'values'), backgroundColor: color, borderRadius: 4, maxBarThickness: 34 }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: chartColors.border }, ticks: { color: chartColors.textMuted } },
          x: { grid: { display: false }, ticks: { color: chartColors.textMuted } }
        }
      }
    });
  });

  document.querySelectorAll('[data-chart="doughnut"]').forEach(function (el) {
    if (!window.Chart) return;
    new Chart(el, {
      type: 'doughnut',
      data: {
        labels: parseData(el, 'labels'),
        datasets: [{ data: parseData(el, 'values'), backgroundColor: [chartColors.primary, chartColors.accent, chartColors.border], borderWidth: 0 }]
      },
      options: { responsive: true, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { color: chartColors.textMuted, boxWidth: 10, padding: 14 } } } }
    });
  });

  /* ---- Fund progress bars ---- */
  document.querySelectorAll('.progress-fill[data-percent]').forEach(function (bar) {
    bar.style.width = bar.dataset.percent + '%';
  });

});
