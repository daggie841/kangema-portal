<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Facilities';
$activeSidebar = 'facilities';

try {
    $facilities = db_query('SELECT * FROM facilities ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin facilities list query failed: ' . $e->getMessage());
    $facilities = [];
}
$statusLabel = ['operational' => 'Operational', 'upgrade_in_progress' => 'Upgrade in Progress', 'planned' => 'Planned'];
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Facilities (<?= count($facilities) ?>)</h3><a href="<?= url('/admin/facilities/add.php') ?>" class="btn btn-primary btn-sm">+ Add Facility</a></div>
  <?php if ($facilities): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Status</th><th>Date Added</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($facilities as $f): ?>
        <tr>
          <td data-label="Name"><?= e($f['name']) ?></td>
          <td data-label="Status"><?= e($statusLabel[$f['status']] ?? $f['status']) ?></td>
          <td data-label="Date Added"><?= $f['date_added'] ? e(format_date($f['date_added'])) : '—' ?></td>
          <td>
            <a href="<?= url('/admin/facilities/edit.php?id=') ?><?= (int) $f['id'] ?>" class="card-link">Edit</a>
            &nbsp;|&nbsp;
            <a href="<?= url('/admin/facilities/delete.php?id=') ?><?= (int) $f['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this facility?">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No facilities added yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
