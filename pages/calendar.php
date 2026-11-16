<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/calendar.php';

$pageTitle = 'School Calendar';
$pageDescription = 'The official school calendar of activities for ' . setting('school_name', APP_NAME) . '.';
$activeNav = 'calendar';

$terms = cal_terms();
$year = (int) ($_GET['year'] ?? 0);
$termNo = (int) ($_GET['term'] ?? 0);
$current = cal_current_term();
if ($year <= 0 || $termNo <= 0) {
    $year = (int) $current['year'];
    $termNo = (int) $current['term'];
}
$term = cal_term($termNo, $year);
if (!$term) {
    $term = $current;
    $year = (int) $term['year'];
    $termNo = (int) $term['term'];
}

$monthParam = (string) ($_GET['month'] ?? '');
$today = new DateTimeImmutable('today');
$monthStart = null;
if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    try {
        $monthStart = new DateTimeImmutable($monthParam . '-01');
    } catch (Throwable $e) {
        $monthStart = null;
    }
}
if (!$monthStart) {
    $inTerm = $today >= new DateTimeImmutable($term['starts_on']) && $today <= new DateTimeImmutable($term['ends_on']);
    $monthStart = $inTerm ? $today->modify('first day of this month') : new DateTimeImmutable($term['starts_on']);
    $monthStart = $monthStart->modify('first day of this month');
}
$monthEnd = $monthStart->modify('last day of this month');

$categoryId = (int) ($_GET['category'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$dayParam = (string) ($_GET['day'] ?? '');
$selectedDay = null;
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dayParam)) {
    try {
        $selectedDay = new DateTimeImmutable($dayParam);
    } catch (Throwable $e) {
        $selectedDay = null;
    }
}
if (!$selectedDay) {
    $selectedDay = ($today >= $monthStart && $today <= $monthEnd) ? $today : $monthStart;
}

$where = [
    "e.status IN ('published','postponed','cancelled')",
    "e.visibility = 'public'",
    'e.year = ?',
    'e.term = ?',
];
$params = [$year, $termNo];
if ($categoryId > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryId;
}
if ($q !== '') {
    $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = ' WHERE ' . implode(' AND ', $where);

// Activities that touch the displayed month (multi-day activities appear on each day).
$monthEvents = [];
$upcoming = [];
try {
    $monthEvents = db_query(
        "SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id" . $whereSql .
        ' AND e.start_date <= ? AND COALESCE(e.end_date, e.start_date) >= ?
          ORDER BY e.start_date ASC, e.start_time ASC, e.id ASC',
        array_merge($params, [$monthEnd->format('Y-m-d'), $monthStart->format('Y-m-d')])
    )->fetchAll();
    $upcoming = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id" . $whereSql .
        ' AND COALESCE(e.end_date, e.start_date) >= CURDATE()
          ORDER BY e.start_date ASC, e.start_time ASC LIMIT 8',
        $params
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('calendar', 'Public calendar query failed: ' . $e->getMessage());
}

$byDay = [];
foreach ($monthEvents as $ev) {
    foreach (cal_event_dates($ev) as $d) {
        $byDay[$d][] = $ev;
    }
}
$selectedKey = $selectedDay->format('Y-m-d');
$dayEvents = $byDay[$selectedKey] ?? [];

$categories = cal_categories(true);
$monthLabel = $monthStart->format('F Y');
$prevMonth = $monthStart->modify('-1 month');
$nextMonth = $monthStart->modify('+1 month');

$qs = static function (array $overrides = []) use ($year, $termNo, $categoryId, $q, $monthStart, $selectedDay): string {
    $base = [
        'year' => $year,
        'term' => $termNo,
        'month' => $monthStart->format('Y-m'),
        'day' => $selectedDay->format('Y-m-d'),
    ];
    if ($categoryId > 0) $base['category'] = $categoryId;
    if ($q !== '') $base['q'] = $q;
    return url('/pages/calendar.php') . '?' . http_build_query(array_merge($base, $overrides));
};

$isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1' && (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
if (!$isAjax) {
    require __DIR__ . '/../includes/header.php';
}
?>
<div id="calendar-root">
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / School Calendar</p>
    <h1>School Calendar</h1>
    <p><?= e(cal_term_label($termNo, $year)) ?> · <?= e(format_date($term['starts_on'], 'd M Y')) ?> – <?= e(format_date($term['ends_on'], 'd M Y')) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cal-toolbar">
      <form method="get" action="<?= url('/pages/calendar.php') ?>" class="cal-filters">
        <div class="form-group">
          <label for="cal-year">Academic year</label>
          <select id="cal-year" name="year">
            <?php
            $yearsList = [];
            foreach ($terms as $t) { $yearsList[(int) $t['year']] = (int) $t['year']; }
            krsort($yearsList);
            foreach ($yearsList as $y): ?>
              <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cal-term">Term</label>
          <select id="cal-term" name="term">
            <?php foreach ([1, 2, 3] as $t):
                $exists = cal_term($t, $year); ?>
              <option value="<?= $t ?>" <?= $termNo === $t ? 'selected' : '' ?> <?= !$exists ? 'disabled' : '' ?>>Term <?= $t ?><?= !$exists ? ' (not set)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cal-category">Category</label>
          <select id="cal-category" name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cal-q">Search</label>
          <input id="cal-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Activity, venue…">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <?php if ($categoryId || $q !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/pages/calendar.php') . '?year=' . $year . '&term=' . $termNo) ?>">Clear</a><?php endif; ?>
      </form>
      <div class="cal-toolbar-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/pages/calendar_pdf.php') . '?year=' . $year . '&term=' . $termNo . '&month=' . $monthStart->format('Y-m') . ($categoryId ? '&category=' . $categoryId : '')) ?>">Download PDF</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('/parent/login.php') ?>">Parent portal</a>
      </div>
    </div>

    <div class="cal-layout">
      <div class="panel cal-panel">
        <div class="cal-month-head">
          <a class="cal-nav" href="<?= e($qs(['month' => $prevMonth->format('Y-m'), 'day' => $prevMonth->format('Y-m-01')])) ?>" aria-label="Previous month">&larr;</a>
          <h2><?= e($monthLabel) ?></h2>
          <a class="cal-nav" href="<?= e($qs(['month' => $nextMonth->format('Y-m'), 'day' => $nextMonth->format('Y-m-01')])) ?>" aria-label="Next month">&rarr;</a>
        </div>

        <div class="cal-grid" role="grid" aria-label="Calendar for <?= e($monthLabel) ?>">
          <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow): ?>
            <div class="cal-dow" role="columnheader"><?= $dow ?></div>
          <?php endforeach; ?>

          <?php
          $firstDow = (int) $monthStart->format('N'); // 1 = Monday
          $lead = $firstDow - 1;
          $gridStart = $monthStart->modify('-' . $lead . ' days');
          $daysInMonth = (int) $monthEnd->format('j');
          $cells = (int) ceil(($lead + $daysInMonth) / 7) * 7;
          for ($i = 0; $i < $cells; $i++):
              $day = $gridStart->modify('+' . $i . ' days');
              $key = $day->format('Y-m-d');
              $inMonth = $day->format('Y-m') === $monthStart->format('Y-m');
              $events = $inMonth ? ($byDay[$key] ?? []) : [];
              $classes = ['cal-day'];
              if (!$inMonth) $classes[] = 'is-other';
              if ($key === $today->format('Y-m-d')) $classes[] = 'is-today';
              if ($key === $selectedKey) $classes[] = 'is-selected';
              if ((int) $day->format('N') >= 6) $classes[] = 'is-weekend';
              if ($events) $classes[] = 'has-events';
              $dayTitle = $events ? implode(' · ', array_map(static fn($x) => $x['title'], $events)) : '';
          ?>
            <a class="<?= implode(' ', $classes) ?>" role="gridcell" href="<?= $inMonth ? e($qs(['day' => $key, 'month' => $day->format('Y-m')])) : '#' ?>" <?= $inMonth ? '' : 'tabindex="-1" aria-hidden="true"' ?> <?= $dayTitle ? 'title="' . e($dayTitle) . '"' : '' ?>>
              <span class="cal-day-num"><?= (int) $day->format('j') ?></span>
              <?php if ($events): ?>
                <span class="cal-dots" aria-hidden="true">
                  <?php foreach (array_slice($events, 0, 4) as $ev): ?>
                    <span class="cal-dot" style="background:<?= e($ev['category_color'] ?: '#0b4a3a') ?>;"></span>
                  <?php endforeach; ?>
                  <?php if (count($events) > 4): ?><span class="cal-dot-more">+<?= count($events) - 4 ?></span><?php endif; ?>
                </span>
                <span class="cal-ev-list">
                  <?php foreach (array_slice($events, 0, 2) as $ev): ?>
                    <span class="cal-ev" style="--cal-ev:<?= e($ev['category_color'] ?: '#0b4a3a') ?>;"><?= e($ev['title']) ?></span>
                  <?php endforeach; ?>
                  <?php if (count($events) > 2): ?><span class="cal-ev-more">+<?= count($events) - 2 ?> more</span><?php endif; ?>
                </span>
              <?php endif; ?>
            </a>
          <?php endfor; ?>
        </div>

        <div class="cal-legend">
          <?php foreach ($categories as $c): ?>
            <?php if (!empty($c['color'])): ?>
              <span class="cal-legend-item"><span class="cal-dot" style="background:<?= e($c['color']) ?>;"></span><?= e($c['name']) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <aside class="cal-side">
        <div class="panel">
          <div class="panel-head"><h3><?= e($selectedDay->format('l, d M Y')) ?></h3></div>
          <?php if ($dayEvents): ?>
            <ul class="cal-day-list">
              <?php foreach ($dayEvents as $ev): ?>
                <li>
                  <a href="<?= url('/pages/calendar_event.php') ?>?id=<?= (int) $ev['id'] ?>"><strong><?= e($ev['title']) ?></strong></a>
                  <div class="cal-meta">
                    <?php if (!empty($ev['all_day'])): ?>All day<?php elseif ($ev['start_time']): ?><?= e(date('g:i A', strtotime($ev['start_time']))) ?><?= $ev['end_time'] ? ' – ' . e(date('g:i A', strtotime($ev['end_time']))) : '' ?><?php endif; ?>
                    <?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?>
                  </div>
                  <div class="cal-badges">
                    <?php if ($ev['category_name']): ?><span class="badge" style="background:<?= e($ev['category_color'] ?: '#5c6560') ?>;color:#fff;"><?= e($ev['category_name']) ?></span><?php endif; ?>
                    <?php if ($ev['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
                    <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="form-note">No public activities are scheduled for this day.</p>
          <?php endif; ?>
        </div>

        <div class="panel">
          <div class="panel-head"><h3>Upcoming activities</h3></div>
          <?php if ($upcoming): ?>
            <ul class="cal-day-list">
              <?php foreach ($upcoming as $ev): ?>
                <li>
                  <div class="cal-date-chip"><?= e(format_date($ev['start_date'], 'd M')) ?></div>
                  <a href="<?= url('/pages/calendar_event.php') ?>?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a>
                  <?php if ($ev['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
                  <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="form-note">No upcoming public activities for this term.</p>
          <?php endif; ?>
        </div>

        <div class="panel cal-parent-note">
          <h3>Parents</h3>
          <p>Sign in to the parent portal to see activities for your own children, including notices that are not shown publicly.</p>
          <a class="btn btn-primary btn-sm" href="<?= url('/parent/login.php') ?>">Parent sign in</a>
        </div>
      </aside>
    </div>

    <p class="form-note" style="margin-top:16px;">Published by <?= e(setting('school_name', APP_NAME)) ?>. Postponed and cancelled activities stay on the calendar with a clear label. Printed copies may not include later changes.</p>
  </div>
</section>
</div>
<?php if ($isAjax) { exit; } ?>
<script>
(function () {
  'use strict';
  var ROOT_ID = 'calendar-root';
  function isCalendarUrl(href) {
    try {
      var u = new URL(href, window.location.origin);
      return /\/pages\/calendar(\.php)?$/.test(u.pathname);
    } catch (e) { return false; }
  }
  function withAjax(url) {
    return url + (url.indexOf('?') === -1 ? '?' : '&') + 'ajax=1';
  }
  async function loadCalendar(url, push) {
    var root = document.getElementById(ROOT_ID);
    if (!root) { window.location.href = url; return; }
    root.style.opacity = '0.55';
    root.style.pointerEvents = 'none';
    try {
      var res = await fetch(withAjax(url), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var html = await res.text();
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var next = doc.getElementById(ROOT_ID);
      if (!next) { window.location.href = url; return; }
      root.replaceWith(next);
      if (push !== false) {
        try { history.pushState({ url: url }, '', url); } catch (e) {}
      }
      document.title = doc.title || document.title;
    } catch (err) {
      window.location.href = url;
    } finally {
      var r = document.getElementById(ROOT_ID);
      if (r) { r.style.opacity = ''; r.style.pointerEvents = ''; }
    }
  }
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a') : null;
    if (!a) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || a.target === '_blank') return;
    if (!isCalendarUrl(href)) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    e.preventDefault();
    loadCalendar(href, true);
  });
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.classList || !form.classList.contains('cal-filters')) return;
    e.preventDefault();
    var fd = new FormData(form);
    var params = new URLSearchParams();
    fd.forEach(function (v, k) { params.append(k, v); });
    var url = form.getAttribute('action') + '?' + params.toString();
    loadCalendar(url, true);
  });
  window.addEventListener('popstate', function () {
    if (isCalendarUrl(window.location.href)) loadCalendar(window.location.href, false);
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>