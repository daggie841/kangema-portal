<?php
/**
 * includes/calendar_grid.php
 *
 * Shared month-grid partial for the public and parent calendars.
 *
 * Expects in scope:
 *   $monthLabel, $monthStart, $monthEnd, $today, $selectedKey, $byDay,
 *   $categories, $prevMonth, $nextMonth, $qs (Closure), $calMode ('public'|'parent').
 */
$calMode = $calMode ?? 'public';
$isParent = $calMode === 'parent';
?>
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
      if (!$isParent && (int) $day->format('N') >= 6) $classes[] = 'is-weekend';
      if ($events) $classes[] = 'has-events';
      $dayTitle = $events ? implode(' · ', array_map(static fn($x) => $x['title'], $events)) : '';
  ?>
    <a class="<?= implode(' ', $classes) ?>" role="gridcell"
       href="<?= $inMonth ? e($qs(['day' => $key, 'month' => $day->format('Y-m')])) : '#' ?>"
       <?= $inMonth ? '' : 'tabindex="-1" aria-hidden="true"' ?>
       <?= $dayTitle ? 'title="' . e($dayTitle) . '"' : '' ?>>
      <span class="cal-day-num"><?= (int) $day->format('j') ?></span>
      <?php if ($events): ?>
        <span class="cal-dots" aria-hidden="true">
          <?php foreach (array_slice($events, 0, 4) as $ev): ?>
            <span class="cal-dot" style="background:<?= e($ev['category_color'] ?: '#0b4a3a') ?>;"></span>
          <?php endforeach; ?>
          <?php if (count($events) > 4): ?><span class="cal-dot-more">+<?= count($events) - 4 ?></span><?php endif; ?>
        </span>
        <?php if (!$isParent): ?>
          <span class="cal-ev-list">
            <?php foreach (array_slice($events, 0, 2) as $ev): ?>
              <span class="cal-ev" style="--cal-ev:<?= e($ev['category_color'] ?: '#0b4a3a') ?>;"><?= e($ev['title']) ?></span>
            <?php endforeach; ?>
            <?php if (count($events) > 2): ?><span class="cal-ev-more">+<?= count($events) - 2 ?> more</span><?php endif; ?>
          </span>
        <?php endif; ?>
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
