<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'School Calendar';
$activeSidebar = 'calDashboard';
$isManager = cal_is_manager();
$term = cal_current_term();

$counts = array_fill_keys(array_keys(cal_statuses()), 0);
$upcoming = [];
$recent = [];
$parentCount = 0;
$childLinks = 0;
$mineCount = 0;

try {
    foreach (db_query('SELECT status, COUNT(*) AS c FROM calendar_events GROUP BY status') as $r) {
        $counts[$r['status']] = (int) $r['c'];
    }
    $upcoming = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         WHERE e.status IN ('published', 'postponed') AND COALESCE(e.end_date, e.start_date) >= CURDATE()
         ORDER BY e.start_date ASC, e.start_time ASC LIMIT 8"
    )->fetchAll();
    $recent = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         ORDER BY e.updated_at DESC LIMIT 8"
    )->fetchAll();
    $parentCount = (int) db_query('SELECT COUNT(*) AS c FROM parent_accounts WHERE is_active = 1')->fetch()['c'];
    $childLinks = (int) db_query('SELECT COUNT(*) AS c FROM parent_students WHERE verified_at IS NOT NULL')->fetch()['c'];
    $mineCount = (int) db_query('SELECT COUNT(*) AS c FROM calendar_events WHERE created_by = ?', [current_user()['id'] ?? 0])->fetch()['c'];
} catch (Throwable $e) {
    khs_log('calendar', 'Calendar dashboard failed: ' . $e->getMessage());
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<?php if ($term['id']): ?>
<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head">
    <h3><?= e(cal_term_label((int) $term['term'], (int) $term['year'])) ?> · Active term</h3>
    <span class="badge badge-success">Active</span>
  </div>
  <p class="form-note" style="margin:0;">
    <?= e(format_date($term['starts_on'], 'd M Y')) ?> – <?= e(format_date($term['ends_on'], 'd M Y')) ?>
    <?php if (!empty($term['midterm_starts_on'])): ?> · Midterm break <?= e(format_date($term['midterm_starts_on'], 'd M')) ?> – <?= e(format_date($term['midterm_ends_on'], 'd M Y')) ?><?php endif; ?>
  </p>
</div>
<?php else: ?>
  <div class="alert show alert-warning">No term is active yet. <a href="<?= url('/admin/calendar/terms.php') ?>">Create or activate a term</a> so activities can be scheduled.</div>
<?php endif; ?>

<div class="stats-strip" style="margin-top:0;margin-bottom:20px;grid-template-columns:repeat(4,1fr);">
  <div class="stat-card"><div class="stat-value"><?= $counts['pending'] ?></div><div class="stat-label">Awaiting approval</div></div>
  <div class="stat-card"><div class="stat-value"><?= $counts['approved'] ?></div><div class="stat-label">Approved, unpublished</div></div>
  <div class="stat-card"><div class="stat-value"><?= $counts['published'] + $counts['postponed'] ?></div><div class="stat-label">Live on calendar</div></div>
  <div class="stat-card"><div class="stat-value"><?= $parentCount ?></div><div class="stat-label">Active parent accounts</div></div>
</div>

<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head"><h3>Quick actions</h3></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <?php if (cal_can_submit()): ?><a class="btn btn-primary btn-sm" href="<?= url('/admin/calendar/event_edit.php') ?>">+ Submit an activity</a><?php endif; ?>
    <?php if ($isManager): ?>
      <a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/approvals.php') ?>">Approval queue (<?= $counts['pending'] ?>)</a>
      <a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/terms.php') ?>">Academic years &amp; terms</a>
      <a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/categories.php') ?>">Categories</a>
      <a class="btn btn-ghost btn-sm" href="<?= url('/admin/calendar/guardians.php') ?>">Guardian contacts</a>
    <?php endif; ?>
    <a class="btn btn-ghost btn-sm" href="<?= url('/pages/calendar.php') ?>" target="_blank" rel="noopener">Open public calendar</a>
  </div>
  <?php if ($isManager): ?>
    <p class="form-note" style="margin-bottom:0;"><?= $childLinks ?> verified parent–student link<?= $childLinks === 1 ? '' : 's' ?>. Parent accounts verify with the guardian email on file, so keep <a href="<?= url('/admin/calendar/guardians.php') ?>">guardian contacts</a> up to date.</p>
  <?php endif; ?>
</div>

<div class="form-row" style="align-items:start;">
  <div class="panel">
    <div class="panel-head"><h3>Next published activities</h3><a class="card-link" href="<?= url('/admin/calendar/events.php') ?>?status=published">All</a></div>
    <?php if ($upcoming): ?>
      <ul style="list-style:none;padding:0;margin:0;">
        <?php foreach ($upcoming as $ev): ?>
          <li style="border-bottom:1px solid var(--color-border);padding:10px 0;">
            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <a href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>"><strong><?= e($ev['title']) ?></strong></a>
              <span class="badge badge-<?= e(cal_status_class($ev['status'])) ?>"><?= e(cal_status_label($ev['status'])) ?></span>
            </div>
            <div class="form-note"><?= e(cal_event_when($ev)) ?> · <?= e(cal_visibility_label($ev['visibility'])) ?><?= $ev['category_name'] ? ' · ' . e($ev['category_name']) : '' ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="form-note">No upcoming published activities.</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-head"><h3>Recently changed</h3></div>
    <?php if ($recent): ?>
      <ul style="list-style:none;padding:0;margin:0;">
        <?php foreach ($recent as $ev): ?>
          <li style="border-bottom:1px solid var(--color-border);padding:10px 0;">
            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
              <a href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a>
              <span class="badge badge-<?= e(cal_status_class($ev['status'])) ?>"><?= e(cal_status_label($ev['status'])) ?></span>
            </div>
            <div class="form-note">Updated <?= e(format_date($ev['updated_at'], 'd M Y H:i')) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="form-note">No activities yet.</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
