<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
parent_require_login();

$parent = parent_current();
if (isset($_GET['child'])) {
    parent_set_child((int) $_GET['child']);
}
$child = parent_active_child();
$children = parent_children();
$parentNav = 'dashboard';
$pageTitle = 'Parent Dashboard';
$pageDescription = 'Your children and their school activities.';
$activeNav = 'parents';

$term = cal_current_term();
$today = date('Y-m-d');
$upcoming = [];
$recent = [];
$unread = parent_unread_notifications((int) $parent['id']);

if ($child) {
    $events = parent_visible_events((int) $child['id'], (int) $term['year'], (int) $term['term']);
    foreach ($events as $ev) {
        $end = $ev['end_date'] ?: $ev['start_date'];
        if ($end >= $today && count($upcoming) < 8) {
            $upcoming[] = $ev;
        }
    }
}
$recent = parent_notifications((int) $parent['id'], 8);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Parent Portal</p>
    <h1>Welcome, <?= e($parent['full_name']) ?></h1>
    <p><?= e(cal_term_label((int) $term['term'], (int) $term['year'])) ?> · <?= e(format_date($term['starts_on'], 'd M Y')) ?> – <?= e(format_date($term['ends_on'], 'd M Y')) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$children): ?>
      <div class="panel">
        <h3>No children are linked yet</h3>
        <p>Link your child using their admission number and the guardian email registered with the school.</p>
        <a class="btn btn-primary" href="<?= url('/parent/link_child.php') ?>">Add a child</a>
      </div>
    <?php else: ?>
      <div class="parent-children">
        <?php foreach ($children as $c): ?>
          <a class="parent-child-card <?= (int) $c['id'] === (int) $child['id'] ? 'active' : '' ?>" href="<?= url('/parent/index.php') ?>?child=<?= (int) $c['id'] ?>">
            <strong><?= e($c['full_name']) ?></strong>
            <span><?= e($c['class_label'] ?: 'Class not yet recorded') ?></span>
            <?php if ((int) $c['id'] === (int) $child['id']): ?><span class="badge badge-success">Viewing</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="stats-strip" style="margin-top:20px;margin-bottom:24px;grid-template-columns:repeat(3,1fr);">
        <div class="stat-card"><div class="stat-value"><?= count($upcoming) ?></div><div class="stat-label">Upcoming activities</div></div>
        <div class="stat-card"><div class="stat-value"><?= count($children) ?></div><div class="stat-label">Children linked</div></div>
        <div class="stat-card"><div class="stat-value"><?= $unread ?></div><div class="stat-label">Unread notifications</div></div>
      </div>

      <div class="form-row" style="align-items:start;">
        <div class="panel">
          <div class="panel-head">
            <h3>Upcoming for <?= e($child['full_name']) ?></h3>
            <a class="card-link" href="<?= url('/parent/calendar.php') ?>">Full calendar</a>
          </div>
          <?php if ($upcoming): ?>
            <ul class="cal-day-list">
              <?php foreach ($upcoming as $ev): ?>
                <li>
                  <div class="cal-date-chip"><?= e(format_date($ev['start_date'], 'd M')) ?></div>
                  <a href="<?= url('/parent/event.php') ?>?id=<?= (int) $ev['id'] ?>"><strong><?= e($ev['title']) ?></strong></a>
                  <div class="cal-meta"><?= e(cal_event_when($ev)) ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></div>
                  <div class="cal-badges">
                    <span class="badge badge-<?= $ev['visibility'] === 'parents' ? 'info' : 'neutral' ?>"><?= e($ev['visibility'] === 'parents' ? 'For your child' : 'Public') ?></span>
                    <?php if ($ev['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
                    <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="form-note">No upcoming activities for <?= e($child['full_name']) ?> in this term.</p>
          <?php endif; ?>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Recent notifications</h3>
            <a class="card-link" href="<?= url('/parent/notifications.php') ?>">All<?= $unread > 0 ? ' (' . $unread . ' unread)' : '' ?></a>
          </div>
          <?php if ($recent): ?>
            <ul class="cal-day-list">
              <?php foreach ($recent as $n): ?>
                <li class="<?= empty($n['read_at']) ? 'is-unread' : '' ?>">
                  <a href="<?= url('/parent/event.php') ?>?id=<?= (int) $n['event_id'] ?>"><?= e($n['title']) ?></a>
                  <div class="cal-meta"><?= e(ucfirst($n['kind'])) ?> · <?= e(format_date($n['created_at'], 'd M Y')) ?></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="form-note">No notifications yet. They appear when a relevant activity is published, moved or cancelled.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="panel" style="margin-top:20px;">
        <div class="panel-head"><h3>Your family</h3><a class="card-link" href="<?= url('/parent/link_child.php') ?>">Manage children</a></div>
        <div class="table-wrap" style="border:none;">
          <table class="data-table responsive-cards">
            <thead><tr><th>Child</th><th>Admission number</th><th>Current class</th></tr></thead>
            <tbody>
            <?php foreach ($children as $c): ?>
              <tr>
                <td data-label="Child"><?= e($c['full_name']) ?></td>
                <td data-label="Admission number"><?= e($c['admission_no'] ?: '—') ?></td>
                <td data-label="Current class"><?= e($c['class_label'] ?: 'Not yet recorded') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="form-note" style="margin-bottom:0;">If a class is wrong, the school office must correct the enrolment record. The portal always reads the class from the school database.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
