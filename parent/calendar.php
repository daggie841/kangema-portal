<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
parent_require_login();

$parent = parent_current();
if (isset($_GET['child'])) {
    parent_set_child((int) $_GET['child']);
}
$child = parent_active_child();

$parentNav = 'calendar';
$pageTitle = 'My Children’s Calendar';
$pageDescription = 'School activities for your children.';
$activeNav = 'parents';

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
    $monthStart = ($inTerm ? $today : new DateTimeImmutable($term['starts_on']))->modify('first day of this month');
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

$monthEvents = [];
$upcoming = [];
if ($child) {
    $monthEvents = parent_visible_events(
        (int) $child['id'], $year, $termNo,
        $monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'), $q, $categoryId
    );
    $all = parent_visible_events((int) $child['id'], $year, $termNo, null, null, $q, $categoryId);
    foreach ($all as $ev) {
        if (($ev['end_date'] ?: $ev['start_date']) >= $today->format('Y-m-d') && count($upcoming) < 8) {
            $upcoming[] = $ev;
        }
    }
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
    return url('/parent/calendar.php') . '?' . http_build_query(array_merge($base, $overrides));
};

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / Calendar</p>
    <h1>School Calendar</h1>
    <p><?= e(cal_term_label($termNo, $year)) ?><?= $child ? ' · activities for ' . e($child['full_name']) : '' ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$child): ?>
      <div class="panel">
        <h3>No child is linked yet</h3>
        <p>Add your child first, then their activities will appear here.</p>
        <a class="btn btn-primary" href="<?= url('/parent/link_child.php') ?>">Add a child</a>
      </div>
    <?php else: ?>
      <div class="cal-toolbar">
        <form method="get" action="<?= url('/parent/calendar.php') ?>" class="cal-filters">
          <div class="form-group">
            <label for="p-year">Academic year</label>
            <select id="p-year" name="year">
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
            <label for="p-term">Term</label>
            <select id="p-term" name="term">
              <?php foreach ([1, 2, 3] as $t): $exists = cal_term($t, $year); ?>
                <option value="<?= $t ?>" <?= $termNo === $t ? 'selected' : '' ?> <?= !$exists ? 'disabled' : '' ?>>Term <?= $t ?><?= !$exists ? ' (not set)' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="p-category">Category</label>
            <select id="p-category" name="category">
              <option value="0">All categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="p-q">Search</label>
            <input id="p-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Activity, venue…">
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        </form>
        <div class="cal-toolbar-actions">
          <span class="badge badge-info">Includes activities for <?= e($child['full_name']) ?></span>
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
            $firstDow = (int) $monthStart->format('N');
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
                if ($events) $classes[] = 'has-events';
            ?>
              <a class="<?= implode(' ', $classes) ?>" role="gridcell" href="<?= $inMonth ? e($qs(['day' => $key, 'month' => $day->format('Y-m')])) : '#' ?>" <?= $inMonth ? '' : 'tabindex="-1" aria-hidden="true"' ?>>
                <span class="cal-day-num"><?= (int) $day->format('j') ?></span>
                <?php if ($events): ?>
                  <span class="cal-dots">
                    <?php foreach (array_slice($events, 0, 4) as $ev): ?>
                      <span class="cal-dot" style="background:<?= e($ev['category_color'] ?: '#0b4a3a') ?>;"></span>
                    <?php endforeach; ?>
                  </span>
                <?php endif; ?>
              </a>
            <?php endfor; ?>
          </div>

          <div class="cal-legend">
            <?php foreach ($categories as $c): ?>
              <span class="cal-legend-item"><span class="cal-dot" style="background:<?= e($c['color']) ?>;"></span><?= e($c['name']) ?></span>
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
                    <a href="<?= url('/parent/event.php') ?>?id=<?= (int) $ev['id'] ?>"><strong><?= e($ev['title']) ?></strong></a>
                    <div class="cal-meta"><?= e(cal_event_when($ev)) ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></div>
                    <div class="cal-badges">
                      <?php if ($ev['visibility'] === 'parents'): ?><span class="badge badge-info">For your child</span><?php endif; ?>
                      <?php if ($ev['category_name']): ?><span class="badge" style="background:<?= e($ev['category_color'] ?: '#5c6560') ?>;color:#fff;"><?= e($ev['category_name']) ?></span><?php endif; ?>
                      <?php if ($ev['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
                      <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="form-note">No activities for <?= e($child['full_name']) ?> on this day.</p>
            <?php endif; ?>
          </div>

          <div class="panel">
            <div class="panel-head"><h3>Upcoming</h3></div>
            <?php if ($upcoming): ?>
              <ul class="cal-day-list">
                <?php foreach ($upcoming as $ev): ?>
                  <li>
                    <div class="cal-date-chip"><?= e(format_date($ev['start_date'], 'd M')) ?></div>
                    <a href="<?= url('/parent/event.php') ?>?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a>
                    <?php if ($ev['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
                    <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="form-note">No upcoming activities.</p>
            <?php endif; ?>
          </div>
        </aside>
      </div>

      <p class="form-note" style="margin-top:16px;">This view combines public activities with activities addressed to <?= e($child['full_name']) ?>'s class or record. Student names from other families are never shown.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
