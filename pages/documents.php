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

$isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1' && (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
if (!$isAjax) {
    require __DIR__ . '/../includes/header.php';
}
?>
<div id="documents-root">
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
</div>
<?php if ($isAjax) { exit; } ?>
<script>
(function () {
  'use strict';
  var ROOT_ID = 'documents-root';
  function isDocumentsUrl(href) {
    try {
      var u = new URL(href, window.location.origin);
      return /\/pages\/documents(\.php)?$/.test(u.pathname);
    } catch (e) { return false; }
  }
  function withAjax(url) {
    return url + (url.indexOf('?') === -1 ? '?' : '&') + 'ajax=1';
  }
  async function loadDocuments(url, push) {
    var root = document.getElementById(ROOT_ID);
    if (!root) { window.location.href = url; return; }
    root.style.opacity = '0.55';
    root.style.pointerEvents = 'none';
    try {
      var res = await fetch(withAjax(url), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var html = await res.text();
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var next = doc.getElementById(ROOT_ID);
      if (!next) { window.location.href = url; return; }
      root.replaceWith(next);
      if (push !== false) {
        try { history.pushState({ url: url }, '', url); } catch (e) {}
      }
      document.title = doc.title || document.title;
    } catch (err) {
      window.location.href = url;
    } finally {
      var r = document.getElementById(ROOT_ID);
      if (r) { r.style.opacity = ''; r.style.pointerEvents = ''; }
    }
  }
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a') : null;
    if (!a) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || a.target === '_blank') return;
    if (!isDocumentsUrl(href)) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    e.preventDefault();
    // Resolve relative hrefs (e.g. "?cat=2") against current URL.
    var resolved = new URL(href, window.location.href).href;
    loadDocuments(resolved, true);
  });
  window.addEventListener('popstate', function () {
    if (isDocumentsUrl(window.location.href)) loadDocuments(window.location.href, false);
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>