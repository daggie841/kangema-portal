<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
parent_require_login();

$parent = parent_current();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'mark_all') {
        parent_mark_notifications_read((int) $parent['id']);
        flash_set('success', 'All notifications marked as read.');
        redirect('/parent/notifications.php');
    }
}

$parentNav = 'notifications';
$pageTitle = 'Notifications';
$pageDescription = 'Updates about school activities relevant to your children.';
$activeNav = 'parents';

$notifications = parent_notifications((int) $parent['id'], 200);
$unread = parent_unread_notifications((int) $parent['id']);
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / Notifications</p>
    <h1>Notifications</h1>
    <p><?= $unread > 0 ? $unread . ' unread' : 'You are up to date' ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="panel">
      <div class="panel-head">
        <h3>Activity updates</h3>
        <?php if ($unread > 0): ?>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-ghost btn-sm">Mark all as read</button>
          </form>
        <?php endif; ?>
      </div>
      <?php if ($notifications): ?>
        <ul class="parent-notifications">
          <?php foreach ($notifications as $n): ?>
            <li class="<?= empty($n['read_at']) ? 'is-unread' : '' ?>">
              <div class="parent-notification-main">
                <a href="<?= url('/parent/event.php') ?>?id=<?= (int) $n['event_id'] ?>"><strong><?= e($n['title']) ?></strong></a>
                <div class="cal-meta">
                  <span class="badge badge-<?= $n['kind'] === 'cancelled' ? 'danger' : ($n['kind'] === 'postponed' ? 'warning' : 'info') ?>"><?= e(ucfirst($n['kind'])) ?></span>
                  <?= e(format_date($n['created_at'], 'd M Y H:i')) ?>
                  · <?= e(cal_event_when($n)) ?>
                </div>
              </div>
              <?php if (empty($n['read_at'])): ?><span class="badge badge-success">New</span><?php else: ?><span class="badge badge-neutral">Read</span><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="form-note">No notifications yet. When an activity for your children is published, postponed or cancelled, it will appear here.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
