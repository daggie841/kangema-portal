<?php
/**
 * includes/admin_header.php
 * Expects $pageTitle and $activeSidebar to be set before inclusion.
 * The including script must call require_login() / require_role()
 * itself before requiring this file.
 */
$pageTitle = $pageTitle ?? 'Dashboard';
$activeSidebar = $activeSidebar ?? '';
$user = current_user();

function sb_active(string $key, string $active): string {
    return $key === $active ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($pageTitle) ?> | Admin | Kangema High School</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,600;0,700;1,500&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <img src="<?= e(upload_url('logo-mark.png')) ?>" alt="KHS crest" class="brand-logo brand-logo-sm">
      <div><strong>Kangema HS</strong><span>Admin Panel</span></div>
    </div>
    <nav class="admin-nav">
      <ul>
        <li><a href="<?= url('/admin/index.php') ?>" class="<?= sb_active('dashboard', $activeSidebar) ?>"><span class="dot"></span>Dashboard</a></li>
      </ul>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Website Content</div>
        <ul>
          <li><a href="<?= url('/admin/settings/general.php') ?>" class="<?= sb_active('settings', $activeSidebar) ?>"><span class="dot"></span>Homepage &amp; Settings</a></li>
          <li><a href="<?= url('/admin/leadership/list.php') ?>" class="<?= sb_active('leadership', $activeSidebar) ?>"><span class="dot"></span>History &amp; Leadership</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Academics</div>
        <ul>
          <li><a href="<?= url('/admin/academics/performance_list.php') ?>" class="<?= sb_active('academics', $activeSidebar) ?>"><span class="dot"></span>KCSE Performance</a></li>
          <li><a href="<?= url('/admin/academics/results_list.php') ?>" class="<?= sb_active('results', $activeSidebar) ?>"><span class="dot"></span>Results Publishing</a></li>
          <li><a href="<?= url('/admin/academics/results_grades.php') ?>" class="<?= sb_active('grades', $activeSidebar) ?>"><span class="dot"></span>Grade Distribution</a></li>
          <li><a href="<?= url('/admin/academics/subjects.php') ?>" class="<?= sb_active('subjects', $activeSidebar) ?>"><span class="dot"></span>Subjects</a></li>
          <li><a href="<?= url('/admin/academics/achievements.php') ?>" class="<?= sb_active('achievements', $activeSidebar) ?>"><span class="dot"></span>Achievements</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">School</div>
        <ul>
          <li><a href="<?= url('/admin/facilities/list.php') ?>" class="<?= sb_active('facilities', $activeSidebar) ?>"><span class="dot"></span>Facilities</a></li>
          <li><a href="<?= url('/admin/gallery/list.php') ?>" class="<?= sb_active('gallery', $activeSidebar) ?>"><span class="dot"></span>Gallery</a></li>
          <li><a href="<?= url('/admin/events/list.php') ?>" class="<?= sb_active('events', $activeSidebar) ?>"><span class="dot"></span>Events</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Operations</div>
        <ul>
          <li><a href="<?= url('/admin/maintenance/list.php') ?>" class="<?= sb_active('maintenance', $activeSidebar) ?>"><span class="dot"></span>Maintenance</a></li>
          <li><a href="<?= url('/admin/assets/list.php') ?>" class="<?= sb_active('assets', $activeSidebar) ?>"><span class="dot"></span>Assets &amp; Inventory</a></li>
          <li><a href="<?= url('/admin/documents/list.php') ?>" class="<?= sb_active('documents', $activeSidebar) ?>"><span class="dot"></span>Document Centre</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Finance</div>
        <ul>
          <li><a href="<?= url('/admin/finance/index.php') ?>" class="<?= sb_active('finance', $activeSidebar) ?>"><span class="dot"></span>Fees &amp; Projects</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Communication</div>
        <ul>
          <li><a href="<?= url('/admin/news/list.php') ?>" class="<?= sb_active('news', $activeSidebar) ?>"><span class="dot"></span>News</a></li>
          <li><a href="<?= url('/admin/messages/list.php') ?>" class="<?= sb_active('messages', $activeSidebar) ?>"><span class="dot"></span>Contact Messages</a></li>
          <li><a href="<?= url('/admin/enquiries/list.php') ?>" class="<?= sb_active('enquiries', $activeSidebar) ?>"><span class="dot"></span>Admissions Enquiries</a></li>
          <li><a href="<?= url('/admin/feedback/list.php') ?>" class="<?= sb_active('feedback', $activeSidebar) ?>"><span class="dot"></span>Feedback &amp; Complaints</a></li>
        </ul>
      </div>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Alumni</div>
        <ul>
          <li><a href="<?= url('/admin/alumni/list.php') ?>" class="<?= sb_active('alumni', $activeSidebar) ?>"><span class="dot"></span>Alumni</a></li>
        </ul>
      </div>
      <?php if (has_role(['super_admin'])): ?>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Administration</div>
        <ul>
          <li><a href="<?= url('/admin/users/list.php') ?>" class="<?= sb_active('users', $activeSidebar) ?>"><span class="dot"></span>Users &amp; Access</a></li>
        </ul>
      </div>
      <?php endif; ?>
      <div class="admin-nav-group">
        <div class="admin-nav-label">Account</div>
        <ul>
          <li><a href="<?= url('/admin/logout.php') ?>"><span class="dot"></span>Log Out</a></li>
        </ul>
      </div>
    </nav>
  </aside>

  <div class="admin-main">
    <div class="admin-topbar">
      <div class="flex-between" style="gap:14px;">
        <button class="admin-sidebar-toggle btn btn-ghost btn-sm">Menu</button>
        <h1><?= e($pageTitle) ?></h1>
      </div>
      <div style="display:flex;align-items:center;gap:16px;">
        <div class="notif-wrap" data-csrf="<?= e(csrf_token()) ?>" data-api="<?= e(url('/admin/notifications/api.php')) ?>">
          <button type="button" id="notif-bell" class="notif-bell" aria-label="Notifications" aria-expanded="false">
            &#128276;<span id="notif-count" class="notif-count" hidden>0</span>
          </button>
          <div id="notif-panel" class="notif-panel" hidden>
            <div class="notif-head">
              <strong>Notifications</strong>
              <button type="button" id="notif-markall" class="card-link">Mark all read</button>
            </div>
            <div id="notif-list" class="notif-list"><p class="form-note" style="padding:12px 14px;">Loading&hellip;</p></div>
          </div>
        </div>
        <div class="admin-user">
          <div class="admin-avatar"><?= e(strtoupper(substr($user['name'] ?? '?', 0, 2))) ?></div>
          <div>
            <div style="font-weight:700;font-size:0.9rem;"><?= e($user['name'] ?? '') ?></div>
            <div style="font-size:0.76rem;color:var(--color-text-muted);"><?= e($user['role'] ?? '') ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="admin-content">
      <?php foreach (flash_all() as $flash): ?>
        <div class="alert show alert-<?= e($flash['type']) ?>" style="<?= $flash['type'] === 'error' ? 'background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);' : '' ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endforeach; ?>
