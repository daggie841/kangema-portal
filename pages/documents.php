<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Document Centre';
$pageDescription = 'Official public documents from ' . setting('school_name') . ': calendars, fee structures, joining instructions, policies and reports.';
$activeNav = 'services';

$catFilter = (int) ($_GET['cat'] ?? 0);
$where = "d.status = 'published' AND d.access_level = 'public'
          AND (d.expiry_date IS NULL OR d.expiry_date >= CURDATE())";
$params = [];
if ($catFilter > 0) { $where .= ' AND d.category_id = ?'; $params[] = $catFilter; }

try {
    $docs = db_query(
        "SELECT d.*, c.name AS category FROM documents d
         LEFT JOIN document_categories c ON c.id = d.category_id
         WHERE $where
         ORDER BY COALESCE(d.published_at, d.uploaded_at) DESC",
        $params
    )->fetchAll();
    $categories = db_query(
        'SELECT c.id, c.name, COUNT(d.id) AS doc_count
         FROM document_categories c
         JOIN documents d ON d.category_id = c.id AND d.status = \'published\' AND d.access_level = \'public\'
         GROUP BY c.id, c.name HAVING doc_count > 0 ORDER BY c.name'
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Public documents query failed: ' . $e->getMessage());
    $docs = []; $categories = [];
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Services / Documents</p>
    <h1>Document Centre</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><span class="eyebrow">Official records</span><h2>Approved public documents</h2></div>

    <?php if ($categories): ?>
    <div class="status-tabs" style="margin-bottom:24px;">
      <a class="btn btn-ghost btn-sm" style="<?= $catFilter === 0 ? 'background:var(--color-primary);color:#fff;' : '' ?>" href="<?= url('/pages/documents.php') ?>">All (<?= count($docs) ?>)</a>
      <?php foreach ($categories as $c): ?>
        <a class="btn btn-ghost btn-sm" style="<?= $catFilter === (int) $c['id'] ? 'background:var(--color-primary);color:#fff;' : '' ?>"
           href="?cat=<?= (int) $c['id'] ?>"><?= e($c['name']) ?> (<?= (int) $c['doc_count'] ?>)</a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($docs): ?>
    <div class="table-wrap">
      <table class="data-table responsive-cards">
        <thead><tr><th>Title</th><th>Category</th><th>Version</th><th>Published</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($docs as $d): ?>
          <tr>
            <td data-label="Title"><?= e($d['title']) ?><?= $d['description'] ? '<br><small style="color:var(--color-text-muted);">' . e($d['description']) . '</small>' : '' ?></td>
            <td data-label="Category"><?= e($d['category'] ?? '—') ?></td>
            <td data-label="Version">v<?= (int) $d['version'] ?></td>
            <td data-label="Published"><?= e(format_date($d['published_at'] ?: $d['uploaded_at'])) ?></td>
            <td><a href="<?= e(upload_url($d['file_path'])) ?>" target="_blank" rel="noopener" download="<?= e(download_filename(trim($d['title'] . ' v' . (int) $d['version']), $d['file_path'])) ?>" class="card-link">Download &darr;</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <p class="form-note">No public documents have been published yet. Please check back soon.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
