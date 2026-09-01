<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Add Event';
$activeSidebar = 'events';
$errors = [];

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
        $image = handle_upload('featured_image', 'news', ALLOWED_IMAGE_TYPES);
        $imagePath = $image ?: null;
        try {
            db_query(
                'INSERT INTO events (name, description, event_date, start_time, end_time, venue, featured_image, registration_info) VALUES (?,?,?,?,?,?,?,?)',
                [$name, $description, $date, $start ?: null, $end ?: null, $venue ?: null, $imagePath, $registration ?: null]
            );
            audit('create', 'events', (int) db()->lastInsertId(), $name);
            $eventWhen = format_date($date);
            nl_notify("New event: {$name}", "Kangema High School added a new event:\n\n{$name}\nDate: {$eventWhen}\nVenue: " . ($venue ?: 'TBA') . "\n\nSee the school calendar for details.");
            flash_set('success', 'Event created.');
            redirect('/admin/events/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Event insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the event. The error has been logged.';
        }
    }
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add Event</h3><a href="<?= url('/admin/events/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-group"><label for="name">Event Name</label><input id="name" name="name" type="text" maxlength="80" required></div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="500"></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="event_date">Date</label><input id="event_date" name="event_date" type="date" required></div>
      <div class="form-group"><label for="venue">Venue</label><input id="venue" name="venue" type="text" maxlength="100"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="start_time">Start Time</label><input id="start_time" name="start_time" type="time"></div>
      <div class="form-group"><label for="end_time">End Time</label><input id="end_time" name="end_time" type="time"></div>
    </div>
    <div class="form-group"><label for="featured_image">Featured Image</label><input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div class="form-group"><label for="registration_info">Registration Info (optional)</label><textarea id="registration_info" name="registration_info" rows="2" maxlength="200"></textarea></div>
    <button type="submit" class="btn btn-primary">Save Event</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
