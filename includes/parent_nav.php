<?php
/**
 * includes/parent_nav.php
 * Secondary navigation for signed-in parent pages. Include after
 * includes/header.php on every page inside /parent.
 * Expects $parentNav (string) to be set to one of: dashboard, calendar,
 * notifications, children.
 */
$parentNav = $parentNav ?? '';
$parentUser = function_exists('parent_current') ? parent_current() : null;
$parentUnread = $parentUser ? parent_unread_notifications((int) $parentUser['id']) : 0;
$parentChild = $parentUser ? parent_active_child() : null;
$parentLinks = [
    'dashboard' => ['label' => 'Dashboard', 'url' => '/parent/index.php'],
    'calendar' => ['label' => 'Calendar', 'url' => '/parent/calendar.php'],
    'attendance' => ['label' => 'Attendance', 'url' => '/parent/attendance.php'],
    'notifications' => ['label' => 'Notifications' . ($parentUnread > 0 ? ' (' . $parentUnread . ')' : ''), 'url' => '/parent/notifications.php'],
    'children' => ['label' => 'My Children', 'url' => '/parent/link_child.php'],
];
?>
<?php if ($parentUser): ?>
<div class="parent-bar">
  <div class="container parent-bar-inner">
    <nav class="parent-nav" aria-label="Parent portal">
      <?php foreach ($parentLinks as $key => $link): ?>
        <a href="<?= url($link['url']) ?>" class="<?= $parentNav === $key ? 'active' : '' ?>"><?= e($link['label']) ?><?php if ($key === 'notifications' && $parentUnread > 0): ?><span class="parent-nav-dot" aria-hidden="true"></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="parent-bar-user">
      <?php if ($parentChild): ?>
        <form method="get" action="<?= url('/parent/index.php') ?>" class="child-switch">
          <label for="child-switch">Viewing</label>
          <select id="child-switch" name="child" onchange="this.form.submit()">
            <?php foreach (parent_children() as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) $parentChild['id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?><?= $c['class_label'] ? ' — ' . e($c['class_label']) : '' ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button type="submit" class="btn btn-ghost btn-sm">Switch</button></noscript>
        </form>
      <?php endif; ?>
      <span class="parent-bar-name"><?= e($parentUser['full_name']) ?></span>
      <a class="btn btn-ghost btn-sm" href="<?= url('/parent/logout.php') ?>">Sign out</a>
    </div>
  </div>
</div>
<?php endif; ?>
