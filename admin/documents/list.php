<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager', 'content_manager']);

$pageTitle = 'Document Centre';
$activeSidebar = 'documents';

$statuses = ['draft', 'reviewed', 'approved', 'published', 'archived'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($filter !== '') { $where[] = 'd.status = ?'; $params[] = $filter; }
if ($search !== '') { $where[] = '(d.title LIKE ? OR d.description LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $rows = db_query(
        "SELECT d.*, c.name AS category, u.full_name AS owner
         FROM documents d
         LEFT JOIN document_categories c ON c.id = d.category_id
         LEFT JOIN users u ON u.id = d.owner_id
         $whereSql ORDER BY d.uploaded_at DESC",
        $params
    )->fetchAll();
    $counts = db_query('SELECT status, COUNT(*) c FROM documents GROUP BY status')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Document list query failed: ' . $e->getMessage());
    $rows = []; $counts = [];
}
$countMap = array_column($counts, 'c', 'status');
$accessBadge = ['public' => 'badge-success', 'staff' => 'badge-info', 'admin' => 'badge-danger'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Documents (<?= count($rows) ?>)</h3>
    <a href="<?= url('/admin/documents/add.php') ?>" class="btn btn-primary btn-sm">+ Upload Document</a>
  </div>

  <div class="status-tabs">
    <a class="btn btn-ghost btn-sm" style="<?= $filter === '' ? 'background:var(--color-primary);color:#fff;' : '' ?>"
       href="?<?= $search !== '' ? 'q=' . urlencode($search) : '' ?>">All (<?= (int) array_sum($countMap) ?>)</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn btn-ghost btn-sm" style="<?= $filter === $s ? 'background:var(--color-primary);color:#fff;' : '' ?>"
         href="?status=<?= $s ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
        <?= e(wf_label($s)) ?> (<?= (int) ($countMap[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>

  <form method="get" style="margin-bottom:18px;">
    <div class="admin-search" style="width:340px;max-width:100%;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search documents..." value="<?= e($search) ?>">
      <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    </div>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Title</th><th>Category</th><th>v</th><th>Status</th><th>Access</th><th>Review / Expiry</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
          $reviewOverdue = $r['status'] !== 'archived' && $r['review_date'] && strtotime($r['review_date']) < time();
          $expired = $r['expiry_date'] && strtotime($r['expiry_date']) < time();
      ?>
        <tr>
          <td data-label="Title"><?= e($r['title']) ?><br><small style="color:var(--color-text-muted);">owner: <?= e($r['owner'] ?? '—') ?></small></td>
          <td data-label="Category"><?= e($r['category'] ?? '—') ?></td>
          <td data-label="Version"><?= (int) $r['version'] ?></td>
          <td data-label="Status"><?= wf_badge($r['status']) ?></td>
          <td data-label="Access"><span class="badge <?= $accessBadge[$r['access_level']] ?>"><?= ucfirst($r['access_level']) ?></span></td>
          <td data-label="Review/Expiry">
            <?php if ($r['review_date']): ?><span class="badge <?= $reviewOverdue ? 'badge-warning' : 'badge-neutral' ?>" title="Review due date">R: <?= e(format_date($r['review_date'])) ?></span> <?php endif; ?>
            <?php if ($r['expiry_date']): ?><span class="badge <?= $expired ? 'badge-danger' : 'badge-neutral' ?>" title="Expiry date">E: <?= e(format_date($r['expiry_date'])) ?></span><?php endif; ?>
            <?php if (!$r['review_date'] && !$r['expiry_date']): ?>—<?php endif; ?>
          </td>
          <td style="display:flex;gap:8px;">
            <a href="<?= url('/admin/documents/edit.php?id=') . (int) $r['id'] ?>" class="card-link">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="form-note">No documents found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
