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
$userPhoto = '';
if ($user && !empty($user['id'])) {
    try {
        $uRow = db_query('SELECT profile_photo FROM users WHERE id = ?', [(int) $user['id']])->fetch();
        $userPhoto = (string) ($uRow['profile_photo'] ?? '');
    } catch (Throwable $e) {
        $userPhoto = '';
    }
}

function sb_active(string $key, string $active): string {
    return $key === $active ? 'active' : '';
}

/**
 * Sidebar visibility mirrors each module's require_role() guards exactly;
 * super_admin bypasses every check (see require_role()).
 * roles: '*' = every staff role, array = those roles only, [] = super admin only.
 */
$ADMIN_NAV = [
    // Teachers and alumni are redirected to their own dashboards by admin/index.php,
    // so they get a single dashboard link instead of a duplicate "Dashboard" entry.
    ['key' => 'dashboard', 'icon' => '📊', 'url' => '/admin/index.php', 'label' => 'Dashboard', 'roles' => ['super_admin', 'academic_manager', 'content_manager', 'editor', 'operations_manager', 'finance_manager']],
    ['key' => 'analytics', 'icon' => '📈', 'url' => '/admin/analytics.php', 'label' => 'Site Traffic', 'roles' => ['super_admin']],
    ['label' => 'Teacher Portal', 'icon' => '🍎', 'items' => [
        ['key' => 'teacherDashboard', 'url' => '/admin/teacher/index.php', 'label' => 'My Dashboard', 'roles' => ['teacher']],
        ['key' => 'teacherStudents', 'url' => '/admin/teacher/students.php', 'label' => 'My Students', 'roles' => ['teacher']],
        ['key' => 'teacherUpload', 'url' => '/admin/teacher/upload.php', 'label' => 'Upload Assignment', 'roles' => ['teacher']],
        ['key' => 'myAssignments', 'url' => '/admin/teacher/my_assignments.php', 'label' => 'My Assignments', 'roles' => ['teacher']],
        ['key' => 'teacherLessonPlans', 'url' => '/admin/teacher/lesson_plans.php', 'label' => 'Lesson Plans', 'roles' => ['teacher']],
        ['key' => 'teacherLessonAdd', 'url' => '/admin/teacher/lesson_plan_add.php', 'label' => 'New Lesson Plan', 'roles' => ['teacher']],
    ]],
    ['label' => 'Attendance', 'icon' => '📋', 'items' => [
        ['key' => 'attMark', 'url' => '/admin/attendance/index.php', 'label' => 'Mark Register', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'attWeekly', 'url' => '/admin/attendance/weekly.php', 'label' => 'Weekly Grid', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'attStudents', 'url' => '/admin/attendance/students.php', 'label' => 'Class Roster', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'attDelegations', 'url' => '/admin/attendance/delegations.php', 'label' => 'Delegations', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'attReport', 'url' => '/admin/attendance/report.php', 'label' => 'Term Report', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'attOverview', 'url' => '/admin/attendance/overview.php', 'label' => 'Overview', 'roles' => ['academic_manager']],
        ['key' => 'attReasons', 'url' => '/admin/attendance/reasons.php', 'label' => 'Reason Codes', 'roles' => ['academic_manager']],
        ['key' => 'attCalendar', 'url' => '/admin/attendance/calendar.php', 'label' => 'Attendance Term Days', 'roles' => ['academic_manager']],
        ['key' => 'attClasses', 'url' => '/admin/attendance/classes.php', 'label' => 'Manage Classes', 'roles' => ['super_admin']],
    ]],
    ['label' => 'School Calendar', 'icon' => '🗓️', 'items' => [
        ['key' => 'calDashboard', 'url' => '/admin/calendar/index.php', 'label' => 'Calendar Overview', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'calEvents', 'url' => '/admin/calendar/events.php', 'label' => 'Activities', 'roles' => ['teacher', 'academic_manager']],
        ['key' => 'calApprovals', 'url' => '/admin/calendar/approvals.php', 'label' => 'Approval Queue', 'roles' => ['academic_manager']],
        ['key' => 'calTerms', 'url' => '/admin/calendar/terms.php', 'label' => 'Academic Years &amp; Terms', 'roles' => ['academic_manager']],
        ['key' => 'calCategories', 'url' => '/admin/calendar/categories.php', 'label' => 'Categories', 'roles' => ['academic_manager']],
        ['key' => 'calGuardians', 'url' => '/admin/calendar/guardians.php', 'label' => 'Guardian Contacts', 'roles' => ['academic_manager']],
    ]],
    ['label' => 'Website Content', 'icon' => '📝', 'items' => [
        ['key' => 'leadership', 'url' => '/admin/leadership/list.php', 'label' => 'History &amp; Leadership', 'roles' => ['content_manager', 'editor']],
        ['key' => 'blogs', 'url' => '/admin/blogs/list.php', 'label' => 'Blog', 'roles' => ['content_manager', 'editor']],
    ]],
    ['label' => 'Academics', 'icon' => '📚', 'items' => [
        ['key' => 'academics', 'url' => '/admin/academics/performance_list.php', 'label' => 'KCSE Performance', 'roles' => ['academic_manager']],
        ['key' => 'results', 'url' => '/admin/academics/results_list.php', 'label' => 'Results Publishing', 'roles' => ['academic_manager']],
        ['key' => 'grades', 'url' => '/admin/academics/results_grades.php', 'label' => 'Grade Distribution', 'roles' => ['academic_manager']],
        ['key' => 'subjects', 'url' => '/admin/academics/subjects.php', 'label' => 'Subjects', 'roles' => ['academic_manager']],
        ['key' => 'best_students', 'url' => '/admin/academics/best_students.php', 'label' => 'Best Students', 'roles' => ['academic_manager']],
        ['key' => 'achievements', 'url' => '/admin/academics/achievements.php', 'label' => 'Achievements', 'roles' => ['academic_manager', 'content_manager']],
        ['key' => 'assignments', 'url' => '/admin/assignments/list.php', 'label' => 'Assignments', 'roles' => ['academic_manager', 'content_manager']],
    ]],
    ['label' => 'School', 'icon' => '🏫', 'items' => [
        ['key' => 'facilities', 'url' => '/admin/facilities/list.php', 'label' => 'Facilities', 'roles' => ['content_manager', 'editor']],
        ['key' => 'gallery', 'url' => '/admin/gallery/list.php', 'label' => 'Gallery', 'roles' => ['content_manager', 'editor']],
        ['key' => 'events', 'url' => '/admin/events/list.php', 'label' => 'Events', 'roles' => ['content_manager', 'editor']],
    ]],
    ['label' => 'Operations', 'icon' => '🔧', 'items' => [
        ['key' => 'maintenance', 'url' => '/admin/maintenance/list.php', 'label' => 'Maintenance', 'roles' => ['operations_manager']],
        ['key' => 'assets', 'url' => '/admin/assets/list.php', 'label' => 'Assets &amp; Inventory', 'roles' => ['operations_manager']],
        ['key' => 'documents', 'url' => '/admin/documents/list.php', 'label' => 'Document Centre', 'roles' => ['operations_manager', 'content_manager']],
    ]],
    ['label' => 'Finance', 'icon' => '💰', 'items' => [
        ['key' => 'finance', 'url' => '/admin/finance/index.php', 'label' => 'Fees &amp; Projects', 'roles' => ['finance_manager']],
    ]],
    ['label' => 'Communication', 'icon' => '📣', 'items' => [
        ['key' => 'news', 'url' => '/admin/news/list.php', 'label' => 'News', 'roles' => ['content_manager', 'editor']],
        ['key' => 'newsletter', 'url' => '/admin/newsletter/dispatch.php', 'label' => 'Email Newsletter', 'roles' => ['content_manager', 'editor']],
        ['key' => 'messages', 'url' => '/admin/messages/list.php', 'label' => 'Contact Messages', 'roles' => ['content_manager', 'editor']],
        ['key' => 'enquiries', 'url' => '/admin/enquiries/list.php', 'label' => 'Admissions Enquiries', 'roles' => ['content_manager', 'editor']],
        ['key' => 'feedback', 'url' => '/admin/feedback/list.php', 'label' => 'Feedback &amp; Complaints', 'roles' => ['content_manager', 'editor']],
    ]],
    ['label' => 'Alumni', 'icon' => '🎓', 'items' => [
        ['key' => 'alumni', 'url' => '/admin/alumni/list.php', 'label' => 'Applications', 'roles' => ['content_manager', 'editor']],
        ['key' => 'alumniStories', 'url' => '/admin/alumni/stories.php', 'label' => 'Stories Review', 'roles' => ['content_manager', 'editor']],
        ['key' => 'myStory', 'url' => '/admin/alumni/my_story.php', 'label' => 'My Story', 'roles' => ['alumni']],
    ]],
    ['label' => 'Administration', 'icon' => '⚙️', 'items' => [
        ['key' => 'settings', 'url' => '/admin/settings/general.php', 'label' => 'Homepage &amp; Settings', 'roles' => []],
        ['key' => 'foundation', 'url' => '/admin/settings/foundation.php', 'label' => 'Our Foundation Section', 'roles' => []],
        ['key' => 'users', 'url' => '/admin/users/list.php', 'label' => 'Users &amp; Access', 'roles' => []],
        ['key' => 'teachers', 'url' => '/admin/teacher/list.php', 'label' => 'Teacher Accounts', 'roles' => ['academic_manager']],
    ]],
    ['label' => 'Account', 'icon' => '👤', 'items' => [
        ['key' => 'myProfile', 'url' => '/admin/my_profile.php', 'label' => 'My Profile', 'roles' => '*'],
        ['key' => 'myPassword', 'url' => '/admin/my_password.php', 'label' => 'Change Password', 'roles' => '*'],
        ['key' => 'logout', 'url' => '/admin/logout.php', 'label' => 'Log Out', 'roles' => '*'],
    ]],
];

function sb_can_view($roles): bool {
    if ($roles === '*') return true;
    if (has_role(['super_admin'])) return true; // super admin sees everything
    return (array) $roles !== [] && has_role((array) $roles);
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
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>?v=<?= (int) (@filemtime(__DIR__ . '/../assets/css/style.css') ?: 1) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <img src="<?= e(upload_url('uploads/images.png')) ?>" alt="KHS crest" class="brand-logo brand-logo-sm">
      <div><strong>Kangema HS</strong><span>Admin Panel</span></div>
    </div>
    <nav class="admin-nav">
      <ul>
        <?php foreach ($ADMIN_NAV as $group0): ?>
          <?php if (isset($group0['items'])): ?>
            <?php
              $visibleItems = array_values(array_filter($group0['items'], fn($it) => sb_can_view($it['roles'])));
              if (!$visibleItems) continue;
              $isOpen = false;
              foreach ($visibleItems as $item) {
                  if (sb_active($item['key'], $activeSidebar) === 'active') { $isOpen = true; break; }
              }
            ?>
            <div class="admin-nav-group <?= $isOpen ? 'open' : '' ?>">
              <button type="button" class="admin-nav-parent" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
                <span class="nav-ico"><?= $group0['icon'] ?? '' ?></span>
                <span class="nav-lbl"><?= $group0['label'] ?></span>
                <span class="nav-chev" aria-hidden="true">▾</span>
              </button>
              <ul class="admin-nav-children">
                <?php foreach ($visibleItems as $item): ?>
                  <li><a href="<?= url($item['url']) ?>" class="<?= sb_active($item['key'], $activeSidebar) ?>"><span class="dot"></span><?= $item['label'] ?></a></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php else: ?>
            <?php if (sb_can_view($group0['roles'] ?? [])): ?>
              <li><a href="<?= url($group0['url']) ?>" class="<?= sb_active($group0['key'], $activeSidebar) ?>"><span class="nav-ico"><?= $group0['icon'] ?? '' ?></span><span class="nav-lbl"><?= $group0['label'] ?></span></a></li>
            <?php endif; ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </nav>
  </aside>

  <div class="admin-main">
    <div class="admin-topbar">
      <div class="admin-topbar-left flex-between" style="gap:14px;">
        <button class="admin-sidebar-toggle btn btn-ghost btn-sm">Menu</button>
        <h1><?= e($pageTitle) ?></h1>
      </div>
      <div class="admin-topbar-actions">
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
          <?php if ($userPhoto !== ''): ?>
            <img class="admin-avatar" src="<?= e(upload_url($userPhoto)) ?>" alt="Profile photo of <?= e($user['name'] ?? '') ?>">
          <?php else: ?>
            <div class="admin-avatar admin-avatar-initials"><?= e(strtoupper(substr($user['name'] ?? '?', 0, 2))) ?></div>
          <?php endif; ?>
          <div class="admin-user-meta">
            <div class="admin-user-name"><?= e($user['name'] ?? '') ?></div>
            <div class="admin-user-role"><?= e($user['role'] ?? '') ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="admin-content">
      <div class="alerts-top">
      <?php foreach (flash_all() as $flash): ?>
        <?= khs_alert($flash['type'], $flash['message']) ?>
      <?php endforeach; ?>
      </div>
