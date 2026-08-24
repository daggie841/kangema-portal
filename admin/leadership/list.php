<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Leadership & History';
$activeSidebar = 'leadership';

try {
    $leaders = db_query('SELECT * FROM leadership ORDER BY category, sort_order')->fetchAll();
    $history = db_query('SELECT * FROM school_history ORDER BY sort_order')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin leadership list query failed: ' . $e->getMessage());
    $leaders = $history = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel" style="margin-bottom:20px;">
  <div class="panel-head"><h3>Leadership Profiles (<?= count($leaders) ?>)</h3><a href="<?= url('/admin/leadership/add.php') ?>" class="btn btn-primary btn-sm">+ Add Profile</a></div>
  <?php if ($leaders): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Position</th><th>Category</th><th>Active</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($leaders as $l): ?>
        <tr>
          <td data-label="Name"><?= e($l['full_name']) ?></td>
          <td data-label="Position"><?= e($l['position']) ?></td>
          <td data-label="Category"><?= e(ucfirst($l['category'])) ?></td>
          <td data-label="Active"><span class="badge <?= $l['is_active'] ? 'badge-success' : 'badge-warning' ?>"><?= $l['is_active'] ? 'Active' : 'Hidden' ?></span></td>
          <td>
            <a href="<?= url('/admin/leadership/edit.php?id=') ?><?= (int) $l['id'] ?>" class="card-link">Edit</a>
            &nbsp;|&nbsp;
            <a href="<?= url('/admin/leadership/delete.php?id=') ?><?= (int) $l['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this profile?">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No leadership profiles added yet.</p><?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>School History Milestones (<?= count($history) ?>)</h3><a href="<?= url('/admin/leadership/history_add.php') ?>" class="btn btn-primary btn-sm">+ Add Milestone</a></div>
  <?php if ($history): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Era</th><th>Title</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($history as $h): ?>
        <tr>
          <td data-label="Era"><?= e($h['era_label']) ?></td>
          <td data-label="Title"><?= e($h['title']) ?></td>
          <td><a href="<?= url('/admin/leadership/history_delete.php?id=') ?><?= (int) $h['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this milestone?">Delete</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No history milestones added yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
