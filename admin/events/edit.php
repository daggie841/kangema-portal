<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Edit Event';
$activeSidebar = 'events';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $event = db_query('SELECT * FROM events WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load event for edit failed: ' . $e->getMessage());
    $event = null;
}
if (!$event) {
    flash_set('error', 'Event not found.');
    redirect('/admin/events/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = clean($_POST['name'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $date = $_POST['event_date'] ?? '';
    $start = $_POST['start_time'] ?? null;
    $end = $_POST['end_time'] ?? null;
    $venue = clean($_POST['venue'] ?? '');
    $registration = clean($_POST['registration_info'] ?? '');

    if ($name === '' || !$date) {
        $errors[] = 'Event name and date are required.';
    }

    if (!$errors) {
        $imagePath = $event['featured_image'];
        $newImage = handle_upload('featured_image', 'news', ALLOWED_IMAGE_TYPES);
        if ($newImage) $imagePath = $newImage;

        try {
            db_query(
                'UPDATE events SET name=?, description=?, event_date=?, start_time=?, end_time=?, venue=?, featured_image=?, registration_info=? WHERE id=?',
                [$name, $description, $date, $start ?: null, $end ?: null, $venue ?: null, $imagePath, $registration ?: null, $id]
            );
            audit('update', 'events', $id, $name);
            $eventWhen = format_date($date);
            nl_notify("Event updated: {$name}", "Kangema High School updated an event:\n\n{$name}\nDate: {$eventWhen}\nVenue: " . ($venue ?: 'TBA') . "\n\nSee the school calendar for the latest details.");
            flash_set('success', 'Event updated.');
            redirect('/admin/events/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Event update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the event. The error has been logged.';
        }
    }
    $event = array_merge($event, $_POST);
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit: <?= e($event['name']) ?></h3><a href="<?= url('/admin/events/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-group"><label for="name">Event Name</label><input id="name" name="name" type="text" maxlength="80" required value="<?= e($event['name']) ?>"></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="500"><?= e($event['description']) ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="event_date">Date</label><input id="event_date" name="event_date" type="date" required value="<?= e($event['event_date']) ?>"></div>
      <div class="form-group"><label for="venue">Venue</label><input id="venue" name="venue" type="text" maxlength="100" value="<?= e($event['venue'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="start_time">Start Time</label><input id="start_time" name="start_time" type="time" value="<?= e($event['start_time'] ?? '') ?>"></div>
      <div class="form-group"><label for="end_time">End Time</label><input id="end_time" name="end_time" type="time" value="<?= e($event['end_time'] ?? '') ?>"></div>
    </div>
    <div class="form-group">
      <label for="featured_image">Featured Image</label>
      <?php if ($event['featured_image']): ?><img src="<?= e(upload_url($event['featured_image'])) ?>" style="max-width:200px;border-radius:8px;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="form-group"><label for="registration_info">Registration Info (optional)</label><textarea id="registration_info" name="registration_info" rows="2" maxlength="200"><?= e($event['registration_info'] ?? '') ?></textarea></div>
    <button type="submit" class="btn btn-primary">Update Event</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
