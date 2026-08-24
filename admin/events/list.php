<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Events';
$activeSidebar = 'events';

try {
    $events = db_query('SELECT id, name, event_date, venue FROM events ORDER BY event_date DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin events list query failed: ' . $e->getMessage());
    $events = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>All Events (<?= count($events) ?>)</h3><a href="<?= url('/admin/events/add.php') ?>" class="btn btn-primary btn-sm">+ Add Event</a></div>
  <?php if ($events): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Date</th><th>Venue</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): ?>
        <tr>
          <td data-label="Name"><?= e($ev['name']) ?></td>
          <td data-label="Date"><?= e(format_date($ev['event_date'])) ?></td>
          <td data-label="Venue"><?= e($ev['venue']) ?></td>
          <td>
            <a href="<?= url('/admin/events/edit.php?id=') ?><?= (int) $ev['id'] ?>" class="card-link">Edit</a>
            &nbsp;|&nbsp;
            <a href="<?= url('/admin/events/delete.php?id=') ?><?= (int) $ev['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this event?">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No events added yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
