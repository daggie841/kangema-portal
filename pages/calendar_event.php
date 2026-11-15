<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/calendar.php';

$id = (int) ($_GET['id'] ?? 0);
$event = cal_event($id);

if (!$event || $event['visibility'] !== 'public' || !cal_event_is_published($event)) {
    http_response_code(404);
    $pageTitle = 'Activity not found';
    $pageDescription = 'The requested school activity could not be found.';
    $activeNav = 'calendar';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="page-hero">
      <div class="container">
        <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/calendar.php') ?>">School Calendar</a></p>
        <h1>Activity not found</h1>
        <p>This activity may have been removed, or it is only available to signed-in parents.</p>
      </div>
    </section>
    <section class="section"><div class="container">
      <p><a class="btn btn-primary" href="<?= url('/pages/calendar.php') ?>">Back to the school calendar</a></p>
      <p class="form-note">If you are a parent, <a href="<?= url('/parent/login.php') ?>">sign in to the parent portal</a> to see activities for your children.</p>
    </div></section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$category = cal_category((int) ($event['category_id'] ?? 0));
$attachments = cal_event_attachments($id);
$pageTitle = $event['title'];
$pageDescription = mb_substr(trim(strip_tags((string) $event['description'])), 0, 180) ?: ('School activity on ' . format_date($event['start_date'], 'd M Y'));
$activeNav = 'calendar';
$term = cal_term((int) $event['term'], (int) $event['year']);
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/pages/calendar.php') ?>">School Calendar</a> / Activity</p>
    <h1><?= e($event['title']) ?></h1>
    <p><?= e(cal_event_when($event)) ?></p>
  </div>
</section>

<section class="section">
  <div class="container">
    <p><a class="card-link" href="<?= url('/pages/calendar.php') ?>?year=<?= (int) $event['year'] ?>&term=<?= (int) $event['term'] ?>">&larr; Back to the calendar</a></p>

    <?php if ($event['status'] === 'postponed'): ?>
      <div class="alert show alert-warning" role="status"><strong>This activity has been postponed.</strong> The dates shown on this page are the updated dates. Please check the calendar for further changes.</div>
    <?php elseif ($event['status'] === 'cancelled'): ?>
      <div class="alert show alert-error" role="status"><strong>This activity has been cancelled.</strong> It remains listed so that families who saw it earlier are not misled.</div>
    <?php endif; ?>

    <div class="cal-detail">
      <div class="panel">
        <p>
          <span class="badge badge-info"><?= e(cal_visibility_label($event['visibility'])) ?></span>
          <?php if ($category): ?><span class="badge" style="background:<?= e($category['color']) ?>;color:#fff;"><?= e($category['name']) ?></span><?php endif; ?>
          <?php if ($event['status'] === 'postponed'): ?><span class="badge badge-warning">Postponed</span><?php endif; ?>
          <?php if ($event['status'] === 'cancelled'): ?><span class="badge badge-danger">Cancelled</span><?php endif; ?>
        </p>
        <p><strong>When:</strong><br><?= e(cal_event_when($event)) ?></p>
        <p><strong>Venue:</strong><br><?= e($event['venue'] ?: 'To be announced') ?></p>
        <p><strong>Academic period:</strong><br><?= e(cal_term_label((int) $event['term'], (int) $event['year'])) ?><?= $term ? ' · ' . e(format_date($term['starts_on'], 'd M Y')) . ' – ' . e(format_date($term['ends_on'], 'd M Y')) : '' ?></p>
        <?php if (!empty($event['department'])): ?><p><strong>Organised by:</strong><br><?= e($event['department']) ?></p><?php endif; ?>

        <?php if (!empty($event['description'])): ?>
          <h3>About this activity</h3>
          <p style="white-space:pre-line;"><?= e($event['description']) ?></p>
        <?php endif; ?>

        <?php if ($attachments): ?>
          <h3>Notices</h3>
          <ul>
            <?php foreach ($attachments as $a): ?>
              <li><a href="<?= e(url('/pages/calendar_notice.php') . '?id=' . (int) $a['id']) ?>" target="_blank" rel="noopener"><?= e($a['original_name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <aside class="panel">
        <h3>Parents</h3>
        <p>Activities for a particular class or a particular student are shown only to signed-in parents of those children.</p>
        <a class="btn btn-primary btn-sm" href="<?= url('/parent/login.php') ?>">Go to the parent portal</a>
        <hr style="margin:16px 0;border:none;border-top:1px solid var(--color-border);">
        <p class="form-note">Activity reference <strong>#<?= (int) $event['id'] ?></strong><br>Last updated <?= e(format_date($event['updated_at'], 'd M Y')) ?></p>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
