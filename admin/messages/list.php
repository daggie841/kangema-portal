<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Contact Messages';
$activeSidebar = 'messages';

try {
    $messages = db_query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin messages list query failed: ' . $e->getMessage());
    $messages = [];
}
$badge = ['unread' => 'badge-warning', 'read' => 'badge-info', 'replied' => 'badge-success'];
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Contact Messages (<?= count($messages) ?>)</h3></div>
  <?php if ($messages): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Subject</th><th>Received</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($messages as $m): ?>
        <tr>
          <td data-label="Name"><?= e($m['full_name']) ?></td>
          <td data-label="Subject"><?= e($m['subject']) ?></td>
          <td data-label="Received"><?= e(format_date($m['created_at'], 'd M Y, g:i A')) ?></td>
          <td data-label="Status"><span class="badge <?= $badge[$m['status']] ?>"><?= ucfirst($m['status']) ?></span></td>
          <td><a href="<?= url('/admin/messages/view.php?id=') ?><?= (int) $m['id'] ?>" class="card-link">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No messages received yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
