/* Kangema High School — shared front-end behaviour
   Charts are fed with real data from the database via data-* attributes
   rendered by PHP, so no numbers are hardcoded here. */
document.addEventListener('DOMContentLoaded', function () {

  /* ---- Mobile nav toggle (closes on outside tap, scroll or link tap) ---- */
  var navToggle = document.querySelector('.nav-toggle');
  var mainNav = document.querySelector('.main-nav');
  if (navToggle && mainNav) {
    var setNav = function (open) {
      mainNav.classList.toggle('open', open);
      navToggle.setAttribute('aria-expanded', String(open));
    };
    navToggle.addEventListener('click', function () {
      setNav(!mainNav.classList.contains('open'));
    });
    // Tap anywhere outside the drawer closes it.
    document.addEventListener('click', function (e) {
      if (mainNav.classList.contains('open') && !e.target.closest('.main-nav') && !e.target.closest('.nav-toggle')) {
        setNav(false);
      }
    });
    // Any scroll closes it.
    window.addEventListener('scroll', function () {
      if (mainNav.classList.contains('open')) setNav(false);
    }, { passive: true });
  }

  /* ---- Mobile menu: accordion submenus ----
     On phones the hamburger drawer shows top-level links only. Tapping a
     parent expands its children and closes any other open submenu. */
  var isMobileMenu = window.matchMedia('(max-width: 780px)');
  document.querySelectorAll('.main-nav li.has-dropdown > a').forEach(function (link) {
    link.addEventListener('click', function (e) {
      if (!isMobileMenu.matches) return; // desktop uses hover
      e.preventDefault();
      var parent = link.parentElement;
      var wasOpen = parent.classList.contains('open');
      parent.parentElement.querySelectorAll('li.has-dropdown.open').forEach(function (li) {
        li.classList.remove('open');
        var a = li.querySelector(':scope > a');
        if (a) a.setAttribute('aria-expanded', 'false');
      });
      if (!wasOpen) {
        parent.classList.add('open');
        link.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* ---- Admin sidebar toggle (mobile) ---- */
  var sidebarToggle = document.querySelector('.admin-sidebar-toggle');
  var sidebar = document.querySelector('.admin-sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', function (e) {
      if (!sidebar.classList.contains('open')) return;
      if (sidebar.contains(e.target) || sidebarToggle.contains(e.target)) return;
      sidebar.classList.remove('open');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        sidebar.classList.remove('open');
      }
    });
  }

  /* ---- Admin sidebar accordion: one group open at a time ---- */
  var adminNav = document.querySelector('.admin-nav');
  if (adminNav) {
    adminNav.querySelectorAll('.admin-nav-parent').forEach(function (parentBtn) {
      parentBtn.addEventListener('click', function () {
        var group = parentBtn.parentElement;
        var wasOpen = group.classList.contains('open');
        group.parentElement.querySelectorAll('.admin-nav-group.open').forEach(function (g) {
          g.classList.remove('open');
          var b = g.querySelector('.admin-nav-parent');
          if (b) b.setAttribute('aria-expanded', 'false');
        });
        if (!wasOpen) {
          group.classList.add('open');
          parentBtn.setAttribute('aria-expanded', 'true');
        }
      });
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

  /* ---- Admin notification bell (AJAX polling) ---- */
  var bell = document.getElementById('notif-bell');
  var notifPanel = document.getElementById('notif-panel');
  var notifList = document.getElementById('notif-list');
  var notifCount = document.getElementById('notif-count');
  var markAllBtn = document.getElementById('notif-markall');
  if (bell && notifPanel && notifList && notifCount) {
    var wrap = document.querySelector('.notif-wrap');
    var csrfToken = wrap ? (wrap.dataset.csrf || '') : '';
    var api = wrap ? wrap.dataset.api : '';

    function timeAgo(iso) {
      var secs = Math.floor((Date.now() - new Date(iso.replace(' ', 'T')).getTime()) / 1000);
      if (isNaN(secs)) return '';
      if (secs < 60) return 'just now';
      if (secs < 3600) return Math.floor(secs / 60) + ' min ago';
      if (secs < 86400) return Math.floor(secs / 3600) + ' hr ago';
      return Math.floor(secs / 86400) + ' day' + (secs >= 172800 ? 's' : '') + ' ago';
    }

    function renderItems(items) {
      if (!items.length) {
        notifList.innerHTML = '<p class="form-note" style="padding:12px 14px;">No notifications yet.</p>';
        return;
      }
      notifList.innerHTML = items.map(function (n) {
        var cls = 'notif-item' + (n.unread ? ' unread' : '');
        var inner = '<span class="notif-type type-' + String(n.type).replace(/[^a-z]/gi, '') + '">' + n.type + '</span>' +
          '<strong>' + n.title + '</strong>' +
          (n.body ? '<small>' + n.body.split('\n')[0] + '</small>' : '') +
          '<time>' + timeAgo(n.created_at) + '</time>';
        return n.link
          ? '<a href="' + n.link + '" class="' + cls + '" data-id="' + n.id + '"' + (n.unread ? ' data-unread="1"' : '') + '>' + inner + '</a>'
          : '<div class="' + cls + '" data-id="' + n.id + '"' + (n.unread ? ' data-unread="1"' : '') + '>' + inner + '</div>';
      }).join('');
    }

    function refresh() {
      fetch(api, { headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data) return;
          notifCount.textContent = data.unread > 99 ? '99+' : data.unread;
          notifCount.hidden = data.unread === 0;
          renderItems(data.items || []);
        })
        .catch(function () { /* network hiccup — try again next poll */ });
    }

    function post(form) {
      form.append('csrf_token', csrfToken);
      return fetch(api, { method: 'POST', body: form })
        .then(function (r) { return r.ok ? r.json() : null; });
    }

    bell.addEventListener('click', function () {
      var open = notifPanel.hidden;
      notifPanel.hidden = !open;
      bell.setAttribute('aria-expanded', String(open));
    });

    document.addEventListener('click', function (e) {
      if (!notifPanel.hidden && !e.target.closest('.notif-wrap')) {
        notifPanel.hidden = true;
        bell.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !notifPanel.hidden) {
        notifPanel.hidden = true;
        bell.setAttribute('aria-expanded', 'false');
      }
    });

    markAllBtn.addEventListener('click', function () {
      var form = new FormData();
      form.append('action', 'read_all');
      post(form).then(refresh);
    });

    // Clicking an unread item marks it read, then follows its link.
    notifList.addEventListener('click', function (e) {
      var item = e.target.closest('[data-unread]');
      if (!item) return;
      e.preventDefault();
      var form = new FormData();
      form.append('action', 'read');
      form.append('id', item.dataset.id);
      post(form).then(function () {
        if (item.tagName === 'A') window.location.href = item.href;
        else refresh();
      });
    });

    refresh();
    setInterval(refresh, 30000);
  }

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
        maintainAspectRatio: false,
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
    function resolveColor(name) {
      return chartColors[name] || name || chartColors.accent;
    }
    var raw = el.dataset.datasets;
    var datasets;
    if (raw) {
      var list = [];
      try { list = JSON.parse(raw); } catch (e) {}
      datasets = list.map(function (c) {
        return {
          label: c.label || '',
          data: c.data || [],
          backgroundColor: resolveColor(c.color),
          borderRadius: 4,
          maxBarThickness: list.length > 1 ? 20 : 34
        };
      });
    } else {
      var color = el.dataset.color === 'navy' ? chartColors.navy : chartColors.accent;
      datasets = [{ label: el.dataset.label || '', data: parseData(el, 'values'), backgroundColor: color, borderRadius: 4, maxBarThickness: 34 }];
    }
    new Chart(el, {
      type: 'bar',
      data: { labels: parseData(el, 'labels'), datasets: datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: datasets.length > 1
            ? { position: 'top', labels: { color: chartColors.textMuted, boxWidth: 10, padding: 12, usePointStyle: true } }
            : { display: false }
        },
        scales: {
          y: { grid: { color: chartColors.border }, ticks: { color: chartColors.textMuted }, beginAtZero: true },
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
      options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { color: chartColors.textMuted, boxWidth: 10, padding: 14 } } } }
    });
  });

  /* ---- Alumni story: Show more / Show less ---- */
  document.querySelectorAll('.story-card').forEach(function (card) {
    var text = card.querySelector('.story-text');
    var btn = card.querySelector('.story-toggle');
    if (!text || !btn) return;
    if (text.scrollHeight > text.clientHeight + 1) {
      btn.hidden = false;
      btn.addEventListener('click', function () {
        var expanded = text.classList.toggle('expanded');
        btn.textContent = expanded ? 'Show less' : 'Show more';
        btn.setAttribute('aria-expanded', String(expanded));
      });
    }
  });

  /* ---- Fund progress bars ---- */
  document.querySelectorAll('.progress-fill[data-percent]').forEach(function (bar) {
    bar.style.width = bar.dataset.percent + '%';
  });

  /* ---- FAQ accordion: opening one item closes the others ---- */
  document.querySelectorAll('.faq-item summary').forEach(function (summary) {
    summary.addEventListener('click', function (e) {
      e.preventDefault(); // take over the native <details> toggle
      var container = summary.closest('.faq-item');
      var currentlyOpen = container.hasAttribute('open');
      document.querySelectorAll('.faq-item[open]').forEach(function (item) {
        item.removeAttribute('open');
      });
      if (!currentlyOpen) {
        container.setAttribute('open', '');
      }
    });
  });

  /* ---- Flash alerts auto-dismiss after 3 seconds ---- */
  document.querySelectorAll('.alert.show').forEach(function (alert) {
    setTimeout(function () {
      alert.classList.add('alert-hide');
    }, 3000);
  });

  /* ---- Reusable modal popups (open via [data-open-modal], close by X,
         Cancel, backdrop click or the Escape key) ---- */
  var openModal = function (id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.add('open');
    document.body.classList.add('modal-open');
    var first = m.querySelector('input, select, textarea, button');
    if (first) first.focus();
  };
  var closeModal = function (m) {
    m.classList.remove('open');
    if (!document.querySelector('.khs-modal.open')) {
      document.body.classList.remove('modal-open');
    }
  };
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-modal]');
    if (opener) {
      e.preventDefault();
      openModal(opener.getAttribute('data-open-modal'));
      return;
    }
    if (e.target.closest('.khs-modal-close') || e.target.closest('[data-close-modal]')) {
      var mod = e.target.closest('.khs-modal');
      if (mod) closeModal(mod);
    }
  });
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('khs-modal')) {
      closeModal(e.target);
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var open = document.querySelector('.khs-modal.open');
      if (open) closeModal(open);
    }
  });
  document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      openModal(btn.getAttribute('data-open-modal'));
    });
  });

  /* ---- Newsletter strip: dismiss hides + remembers ---- */
  var nlStrip = document.getElementById('nl-strip');
  if (nlStrip) {
    var setCookie = function (name, value) {
      document.cookie = name + '=' + encodeURIComponent(value) +
        '; path=/; max-age=31536000; SameSite=Lax';
    };
    var nlClose = nlStrip.querySelector('.nl-close');

    /* Lift the strip above the virtual keyboard on phones so the email
       field stays visible while typing. */
    var nlEmail = nlStrip.querySelector('input[type="email"]');
    function nlSync() {
      if (!nlEmail) return;
      if (document.activeElement === nlEmail && window.visualViewport && window.visualViewport.height < window.innerHeight) {
        nlStrip.classList.add('raise');
      } else {
        nlStrip.classList.remove('raise');
      }
    }
    if (nlEmail) {
      nlEmail.addEventListener('focus', nlSync);
      nlEmail.addEventListener('blur', nlSync);
      if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', nlSync);
        window.visualViewport.addEventListener('scroll', nlSync);
      }
    }

    if (nlClose) {
      nlClose.addEventListener('click', function () {
        setCookie('nl_dismissed', '1');
        nlStrip.classList.add('hide');
      });
    }

    /* Auto-hide after 5 seconds so it doesn't cover the page while reading.
       Cancel the timer while the visitor is typing (focus) so it never
       vanishes mid-entry; resume once they blur. */
    var autoHideTimer = null;
    var scheduleHide = function () {
      if (autoHideTimer) clearTimeout(autoHideTimer);
      if (!nlStrip.classList.contains('hide')) {
        autoHideTimer = setTimeout(function () {
          nlStrip.classList.add('hide');
        }, 5000);
      }
    };
    if (nlEmail) {
      nlEmail.addEventListener('focus', function () {
        if (autoHideTimer) clearTimeout(autoHideTimer);
      });
      nlEmail.addEventListener('blur', scheduleHide);
      nlEmail.addEventListener('input', function () {
        if (autoHideTimer) clearTimeout(autoHideTimer);
        scheduleHide();
      });
    }
    scheduleHide();
  }

  /* ---- Homepage subscribe card: check if the email is already subscribed ---- */
  document.querySelectorAll('.newsletter-card .nl-form[data-check-url]').forEach(function (form) {
    var note = form.parentNode ? form.parentNode.querySelector('.nl-note') : null;
    var emailInput = form.querySelector('input[type="email"]');
    var checkUrl = form.getAttribute('data-check-url') || '';

    var check = function () {
      if (!note || !emailInput) return;
      var email = (emailInput.value || '').trim();
      if (!email || !/.+@.+\..+/.test(email)) {
        note.textContent = '';
        note.className = 'nl-note';
        return;
      }
      fetch(checkUrl + '?email=' + encodeURIComponent(email))
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data.subscribed) {
            note.className = 'nl-note ' + (data.active ? 'already' : 'ok');
            note.textContent = data.active
              ? 'This email is already subscribed \u2014 you\'re all set!'
              : 'This email was previously subscribed \u2014 we\'ll re-activate it.';
          } else {
            note.textContent = '';
            note.className = 'nl-note';
          }
        })
        .catch(function () {
          /* Network/endpoint failure \u2014 let the normal form submit handle it. */
        });
    };

    if (emailInput) {
      emailInput.addEventListener('blur', check);
      emailInput.addEventListener('input', function () {
        if (note) {
          note.textContent = '';
          note.className = 'nl-note';
        }
      });
    }
  });

});
