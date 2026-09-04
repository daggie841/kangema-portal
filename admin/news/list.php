<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'News Articles';
$activeSidebar = 'news';

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    if ($search !== '') {
        $total = db_query("SELECT COUNT(*) c FROM news WHERE title LIKE ?", ["%$search%"])->fetch()['c'];
        $articles = db_query(
            "SELECT n.id, n.title, n.status, n.published_at, n.created_at, c.name AS category
             FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
             WHERE n.title LIKE ? ORDER BY n.created_at DESC LIMIT $perPage OFFSET $offset",
            ["%$search%"]
        )->fetchAll();
    } else {
        $total = db_query("SELECT COUNT(*) c FROM news")->fetch()['c'];
        $articles = db_query(
            "SELECT n.id, n.title, n.status, n.published_at, n.created_at, c.name AS category
             FROM news n LEFT JOIN news_categories c ON c.id = n.category_id
             ORDER BY n.created_at DESC LIMIT $perPage OFFSET $offset"
        )->fetchAll();
    }
} catch (Throwable $e) {
    khs_log('app', 'Admin news list query failed: ' . $e->getMessage());
    $articles = []; $total = 0;
}
$totalPages = max(1, (int) ceil($total / $perPage));
$statusBadge = ['draft' => 'badge-neutral', 'review' => 'badge-warning', 'approved' => 'badge-info', 'published' => 'badge-success', 'archived' => 'badge-neutral'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>All Articles (<?= (int) $total ?>)</h3>
    <a href="<?= url('/admin/news/add.php') ?>" class="btn btn-primary btn-sm">+ Add Article</a>
  </div>
  <form method="get" style="margin-bottom:18px;">
    <div class="admin-search" style="width:320px;max-width:100%;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search by title..." value="<?= e($search) ?>">
    </div>
  </form>
  <?php if ($articles): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table keep-table">
      <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($articles as $a): ?>
        <tr>
          <td data-label="Title"><?= e($a['title']) ?></td>
          <td data-label="Category"><?= e($a['category'] ?? '—') ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$a['status']] ?>"><?= ucfirst($a['status']) ?></span></td>
          <td data-label="Date"><?= e(format_date($a['published_at'] ?: $a['created_at'])) ?></td>
          <td>
            <div class="row-actions">
              <a href="<?= url('/admin/news/edit.php?id=') ?><?= (int) $a['id'] ?>" class="card-link">Edit</a>
              <a href="<?= url('/admin/news/delete.php?id=') ?><?= (int) $a['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this article? This cannot be undone.">Delete</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="pagination" style="margin-top:16px;">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?q=<?= urlencode($search) ?>&page=<?= $p ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No articles found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
