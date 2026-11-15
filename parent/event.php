<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';
parent_require_login();

$parent = parent_current();
$id = (int) ($_GET['id'] ?? 0);
$event = cal_event($id);
$child = parent_active_child();
$children = parent_children();

$allowed = false;
$matchedChild = null;
if ($event && cal_event_is_published($event)) {
    if (($event['visibility'] ?? 'public') === 'public') {
        $allowed = true;
    } else {
        foreach ($children as $c) {
            if (cal_event_matches_student($event, (int) $c['id'])) {
                $allowed = true;
                $matchedChild = $c;
                break;
            }
        }
        if ($allowed && $matchedChild) {
            parent_set_child((int) $matchedChild['id']);
            $child = $matchedChild;
        }
    }
}

if (!$allowed) {
    http_response_code(404);
    $pageTitle = 'Activity not available';
    $pageDescription = 'This activity is not available to your account.';
    $activeNav = 'parents';
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../includes/parent_nav.php';
    ?>
    <section class="page-hero"><div class="container">
      <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / Activity</p>
      <h1>Activity not available</h1>
      <p>This activity is not addressed to any child linked to your account, or it has not been published.</p>
    </div></section>
    <section class="section"><div class="container">
      <a class="btn btn-primary" href="<?= url('/parent/calendar.php') ?>">Back to the parent calendar</a>
    </div></section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Opening an activity marks its portal notification as read for this parent.
parent_mark_notifications_read((int) $parent['id'], $id);

$category = cal_category((int) ($event['category_id'] ?? 0));
$attachments = cal_event_attachments($id);
$pageTitle = $event['title'];
$pageDescription = 'School activity for your child.';
$activeNav = 'parents';
$parentNav = 'calendar';
$term = cal_term((int) $event['term'], (int) $event['year']);
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/parent_nav.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/index.php') ?>">Parent Portal</a> / <a href="<?= url('/parent/calendar.php') ?>">Calendar</a> / Activity</p>
    <h1><?= e($event['title']) ?></h1>
    <p><?= e(cal_event_when($event)) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <p><a class="card-link" href="<?= url('/parent/calendar.php') ?>?year=<?= (int) $event['year'] ?>&term=<?= (int) $event['term'] ?>">&larr; Back to the calendar</a></p>

    <?php if ($event['status'] === 'postponed'): ?>
      <div class="alert show alert-warning" role="status"><strong>This activity has been postponed.</strong> The dates shown below are the updated dates. Please check the calendar for any further changes.</div>
    <?php elseif ($event['status'] === 'cancelled'): ?>
      <div class="alert show alert-error" role="status"><strong>This activity has been cancelled.</strong><?= !empty($event['cancellation_reason']) ? ' Reason: ' . e($event['cancellation_reason']) : '' ?></div>
    <?php endif; ?>

    <div class="cal-detail">
      <div class="panel">
        <p>
          <span class="badge badge-<?= $event['visibility'] === 'parents' ? 'info' : 'neutral' ?>"><?= e($event['visibility'] === 'parents' ? 'For your child' : 'Public activity') ?></span>
          <?php if ($category): ?><span class="badge" style="background:<?= e($category['color']) ?>;color:#fff;"><?= e($category['name']) ?></span><?php endif; ?>
          <?php if ($event['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
          <?php if ($event['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
        </p>

        <p><strong>When:</strong><br><?= e(cal_event_when($event)) ?></p>
        <p><strong>Venue:</strong><br><?= e($event['venue'] ?: 'To be announced') ?></p>
        <p><strong>Academic period:</strong><br><?= e(cal_term_label((int) $event['term'], (int) $event['year'])) ?></p>
        <p><strong>Applies to:</strong><br><?= e(parent_target_label($event, $child)) ?></p>
        <?php if (!empty($event['department'])): ?><p><strong>Organised by:</strong><br><?= e($event['department']) ?></p><?php endif; ?>

        <?php if (!empty($event['description'])): ?>
          <h3>About this activity</h3>
          <p style="white-space:pre-line;"><?= e($event['description']) ?></p>
        <?php endif; ?>

        <?php if (!empty($event['instructions'])): ?>
          <h3>Instructions for parents</h3>
          <div class="parent-instructions" style="white-space:pre-line;"><?= e($event['instructions']) ?></div>
        <?php endif; ?>

        <?php if ($attachments): ?>
          <h3>Notices</h3>
          <ul>
            <?php foreach ($attachments as $a): ?>
              <li><a href="<?= url('/parent/download.php') ?>?id=<?= (int) $a['id'] ?>"><?= e($a['original_name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <p class="form-note" style="margin-top:18px;">Every change to this activity is recorded. If the school moves or cancels it, the calendar and your notifications update as well.</p>
      </div>

      <aside class="panel">
        <h3>Your children</h3>
        <?php if ($children): ?>
          <ul class="cal-day-list">
            <?php foreach ($children as $c): ?>
              <li>
                <a href="<?= url('/parent/index.php') ?>?child=<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?></a>
                <div class="cal-meta"><?= e($c['class_label'] ?: 'Class not yet recorded') ?><?= $child && (int) $c['id'] === (int) $child['id'] ? ' · viewing' : '' ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="form-note">Switch children from the bar above to see their full calendars.</p>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
