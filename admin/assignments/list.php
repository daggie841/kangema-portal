<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager', 'content_manager']);

$pageTitle = 'Assignments';
$activeSidebar = 'assignments';

$statuses = ['draft', 'published', 'archived'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$search = trim($_GET['q'] ?? '');
$yearFilter = (int) ($_GET['year'] ?? 0);
$termFilter = (int) ($_GET['term'] ?? 0);
$subjectFilter = trim($_GET['subject'] ?? '');

$where = [];
$params = [];
if ($filter !== '') { $where[] = 'a.status = ?'; $params[] = $filter; }
if ($search !== '') { $where[] = '(a.title LIKE ? OR a.subject LIKE ? OR a.description LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }
if ($yearFilter > 0) { $where[] = 'a.year = ?'; $params[] = $yearFilter; }
if ($termFilter > 0) { $where[] = 'a.term = ?'; $params[] = $termFilter; }
if ($subjectFilter !== '') { $where[] = 'a.subject LIKE ?'; $params[] = "%$subjectFilter%"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $rows = db_query(
        "SELECT a.*, u.full_name AS owner
         FROM assignments a
         LEFT JOIN users u ON u.id = a.uploaded_by
         $whereSql ORDER BY a.year DESC, a.term, a.subject, a.created_at DESC",
        $params
    )->fetchAll();
    $counts = db_query('SELECT status, COUNT(*) c FROM assignments GROUP BY status')->fetchAll();
    $filterOptions = db_query('SELECT DISTINCT year FROM assignments ORDER BY year DESC')->fetchAll();
    $subjectOptions = db_query('SELECT DISTINCT subject FROM assignments ORDER BY subject')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Assignments list query failed: ' . $e->getMessage());
    $rows = $counts = $filterOptions = $subjectOptions = [];
}
$countMap = array_column($counts, 'c', 'status');
$termLabel = [1 => 'Term 1', 2 => 'Term 2', 3 => 'Term 3'];
$statusBadge = ['draft' => 'badge-neutral', 'published' => 'badge-success', 'archived' => 'badge-neutral'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Assignments (<?= count($rows) ?>)</h3>
    <a href="<?= url('/admin/assignments/add.php') ?>" class="btn btn-primary btn-sm">+ Upload Assignment</a>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $filter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>"
       href="?<?php echo $search !== '' ? 'q=' . urlencode($search) : ''; ?>">All (<?= (int) array_sum($countMap) ?>)</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $filter === $s ? 'background:var(--color-primary);color:#fff;' : '' ?>"
         href="?<?php echo $search !== '' ? 'q=' . urlencode($search) . '&' : ''; ?>status=<?= $s ?>">
        <?= e(wf_label($s)) ?> (<?= (int) ($countMap[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <form method="get" class="form-row" style="align-items:flex-end;gap:10px;max-width:100%;margin-bottom:18px;">
    <div class="admin-search" style="min-width:220px;max-width:300px;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search title, subject..." value="<?= e($search) ?>">
    </div>
    <div class="form-group" style="margin-bottom:0;"><select name="year">
      <option value="">All years</option>
      <?php foreach ($filterOptions as $y): ?><option value="<?= (int) $y['year'] ?>" <?= $yearFilter === (int) $y['year'] ? 'selected' : '' ?>><?= (int) $y['year'] ?></option><?php endforeach; ?>
    </select></div>
    <div class="form-group" style="margin-bottom:0;"><select name="term">
      <option value="">All terms</option>
      <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $termFilter === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div class="form-group" style="margin-bottom:0;"><select name="subject">
      <option value="">All subjects</option>
      <?php foreach ($subjectOptions as $s): ?><option value="<?= e($s['subject']) ?>" <?= $subjectFilter === $s['subject'] ? 'selected' : '' ?>><?= e($s['subject']) ?></option><?php endforeach; ?>
    </select></div>
    <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    <button type="submit" class="btn btn-ghost btn-sm">Filter</button>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Subject</th><th>Year / Term</th><th>Status</th><th>Uploaded by</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Title"><?= e($r['title']) ?><?= $r['description'] ? '<br><small style="color:var(--color-text-muted);">' . e($r['description']) . '</small>' : '' ?></td>
          <td data-label="Subject"><?= e($r['subject']) ?></td>
          <td data-label="Year/Term"><?= (int) $r['year'] ?> / <?= e($termLabel[(int) $r['term']] ?? ('Term ' . $r['term'])) ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$r['status']] ?>"><?= e(wf_label($r['status'])) ?></span></td>
          <td data-label="Uploaded by"><?= e($r['owner'] ?? '—') ?></td>
          <td data-label="Actions">
            <div class="row-actions">
              <a href="<?= url('/admin/assignments/edit.php?id=') . (int) $r['id'] ?>" class="card-link">Edit</a>
              <form method="post" action="<?= url('/admin/assignments/delete.php') ?>"
                    onsubmit="return confirm('Delete assignment &quot;<?= e($r['title']) ?>&quot; permanently? This also removes its PDF.');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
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
    <p class="form-note">No assignments found<?= $filter !== '' || $search !== '' ? ' for the current filter' : '' ?>. Click &ldquo;Upload Assignment&rdquo; to add one.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>