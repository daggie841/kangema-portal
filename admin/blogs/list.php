<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Blog Posts';
$activeSidebar = 'blogs';

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    if ($search !== '') {
        $total = db_query("SELECT COUNT(*) c FROM blogs WHERE title LIKE ?", ["%$search%"])->fetch()['c'];
        $rows = db_query(
            "SELECT b.id, b.title, b.status, b.published_at, b.created_at, u.full_name AS author
             FROM blogs b LEFT JOIN users u ON u.id = b.author_id
             WHERE b.title LIKE ? ORDER BY b.created_at DESC LIMIT $perPage OFFSET $offset",
            ["%$search%"]
        )->fetchAll();
    } else {
        $total = db_query("SELECT COUNT(*) c FROM blogs")->fetch()['c'];
        $rows = db_query(
            "SELECT b.id, b.title, b.status, b.published_at, b.created_at, u.full_name AS author
             FROM blogs b LEFT JOIN users u ON u.id = b.author_id
             ORDER BY b.created_at DESC LIMIT $perPage OFFSET $offset"
        )->fetchAll();
    }
} catch (Throwable $e) {
    khs_log('app', 'Admin blogs list query failed: ' . $e->getMessage());
    $rows = []; $total = 0;
}
$totalPages = max(1, (int) ceil($total / $perPage));
$statusBadge = ['draft' => 'badge-neutral', 'published' => 'badge-success'];

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>All Blog Posts (<?= (int) $total ?>)</h3>
    <a href="<?= url('/admin/blogs/add.php') ?>" class="btn btn-primary btn-sm">+ New Post</a>
  </div>
  <form method="get" style="margin-bottom:18px;">
    <div class="admin-search" style="width:320px;max-width:100%;">
      <span>&#128269;</span>
      <input type="text" name="q" placeholder="Search by title..." value="<?= e($search) ?>">
    </div>
  </form>
  <?php if ($rows): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Title</th><th>Author</th><th>Status</th><th>Published</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Title"><?= e($r['title']) ?></td>
          <td data-label="Author"><?= e($r['author'] ?? '—') ?></td>
          <td data-label="Status"><span class="badge <?= $statusBadge[$r['status']] ?? 'badge-neutral' ?>"><?= ucfirst($r['status']) ?></span></td>
          <td data-label="Published"><?= $r['published_at'] ? e(format_date($r['published_at'])) : '—' ?></td>
          <td>
            <a href="<?= url('/admin/blogs/edit.php?id=') ?><?= (int) $r['id'] ?>" class="card-link">Edit</a>
            &nbsp;|&nbsp;
            <a href="<?= url('/admin/blogs/delete.php?id=') ?><?= (int) $r['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this blog post? This cannot be undone.">Delete</a>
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
    <p class="form-note">No blog posts found.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
