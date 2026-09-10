<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

$pageTitle = 'My Assignments';
$activeSidebar = 'teacherUpload';
$uid = (int) current_user()['id'];

$statusFilter = trim($_GET['status'] ?? ''); // all | draft | published | archived
$where = ['uploaded_by = ?'];
$params = [$uid];
if (in_array($statusFilter, ['draft', 'published', 'archived'], true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

try {
    $assignments = db_query(
        "SELECT id, title, subject, year, term, status, COALESCE(published_at, created_at) AS pub_at
         FROM assignments $whereSql ORDER BY created_at DESC",
        $params
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'My assignments query failed: ' . $e->getMessage());
    $assignments = [];
}

$statusBadge = ['draft' => 'badge-neutral', 'published' => 'badge-success', 'archived' => 'badge-neutral'];
$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>My Assignments (<?= count($assignments) ?>)</h3>
    <a href="<?= url('/admin/teacher/upload.php') ?>" class="btn btn-primary btn-sm">+ Upload</a>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?">All</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'draft' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?status=draft">Drafts</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'published' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?status=published">Published</a>
    <a class="btn btn-ghost btn-sm" style="<?= $statusFilter === 'archived' ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="?status=archived">Archived</a>
  </div>

  <?php if ($assignments): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Year / Term</th><th>Status</th><th>Uploaded</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($assignments as $a): ?>
        <tr>
          <td data-label="Title"><?= e($a['title']) ?></td>
          <td data-label="Subject"><?= e($a['subject']) ?></td>
          <td data-label="Year/Term"><?= (int) $a['year'] ?> / <?= e($termLabel[(int) $a['term']] ?? ('Term ' . $a['term'])) ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$a['status']] ?>"><?= e(wf_label($a['status'])) ?></span></td>
          <td data-label="Uploaded"><?= e(format_date($a['pub_at'], 'd M Y')) ?></td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= url('/admin/teacher/edit.php?id=') . (int) $a['id'] ?>" class="card-link">Edit</a>
              <form method="post" action="<?= url('/admin/teacher/delete.php') ?>"
                    onsubmit="return confirm('Delete assignment &quot;<?= e($a['title']) ?>&quot; permanently? This also removes its PDF.');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <button type="submit" class="card-link" style="background:none;border:none;padding:0;cursor:pointer;color:var(--color-danger);">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">No assignments found. <a href="<?= url('/admin/teacher/upload.php') ?>" class="card-link">Upload one now &rarr;</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>