<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Alumni';
$activeSidebar = 'alumni';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    try {
        db_query('UPDATE alumni SET is_public = ? WHERE id = ?', [$isPublic, $id]);
        audit('update', 'alumni', $id, "is_public=$isPublic");
        flash_set('success', 'Alumni record updated.');
    } catch (Throwable $e) {
        khs_log('database', 'Alumni update failed: ' . $e->getMessage());
        flash_set('error', 'Could not update the record. The error has been logged.');
    }
    redirect('/admin/alumni/list.php');
}

try {
    $alumni = db_query('SELECT * FROM alumni ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin alumni list query failed: ' . $e->getMessage());
    $alumni = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Alumni Registrations (<?= count($alumni) ?>)</h3></div>
  <p class="form-note">Alumni registrations are private by default. Approve a record to publish the name/story publicly on the Alumni page.</p>
  <?php if ($alumni): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Year</th><th>Email</th><th>Story</th><th>Public</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($alumni as $a): ?>
        <tr>
          <td data-label="Name"><?= e($a['full_name']) ?></td>
          <td data-label="Year"><?= e($a['graduation_year']) ?></td>
          <td data-label="Email"><?= e($a['email']) ?></td>
          <td data-label="Story"><?= e(function_exists('mb_substr') ? mb_substr($a['story'] ?? '', 0, 60) : substr($a['story'] ?? '', 0, 60)) ?><?= strlen($a['story'] ?? '') > 60 ? '…' : '' ?></td>
          <td data-label="Public"><span class="badge <?= $a['is_public'] ? 'badge-success' : 'badge-warning' ?>"><?= $a['is_public'] ? 'Public' : 'Private' ?></span></td>
          <td>
            <form method="post" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <input type="hidden" name="is_public" value="<?= $a['is_public'] ? '0' : '1' ?>">
              <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-primary);"><?= $a['is_public'] ? 'Unpublish' : 'Publish' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No alumni registrations yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
