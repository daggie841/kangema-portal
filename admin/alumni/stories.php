<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Alumni Stories';
$activeSidebar = 'alumniStories';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    $total = db_query('SELECT COUNT(*) c FROM alumni_stories')->fetch()['c'];
    $stories = db_query(
        'SELECT s.id, s.title, s.status, s.updated_at, a.full_name, a.graduation_year, a.class_stream
         FROM alumni_stories s JOIN alumni a ON a.id = s.alumni_id
         ORDER BY FIELD(s.status, "submitted", "draft", "rejected", "published"), s.updated_at DESC
         LIMIT ' . $perPage . ' OFFSET ' . $offset
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Alumni stories list query failed: ' . $e->getMessage());
    $stories = [];
    $total = 0;
}
$totalPages = max(1, (int) ceil($total / $perPage));

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Alumni Stories (<?= (int) $total ?>)</h3>
    <a href="<?= url('/admin/alumni/list.php') ?>" class="btn btn-ghost btn-sm">Applications</a>
  </div>
  <p class="form-note">Review stories submitted by alumni. Click <strong>View</strong> to read the full story and approve or reject it. Only <strong>published</strong> stories are visible publicly.</p>
  <?php if ($stories): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Headline</th><th>Alumnus</th><th>Status</th><th>Updated</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($stories as $s):
          $badge = match ($s['status']) {
              'published' => 'badge-success',
              'rejected' => 'badge-danger',
              'submitted' => 'badge-warning',
              default => 'badge-info',
          };
        ?>
        <tr>
          <td data-label="Headline"><?= e($s['title']) ?></td>
          <td data-label="Alumnus"><?= e($s['full_name']) ?><br><small class="form-note" style="font-size:.8rem;">Class of <?= e($s['graduation_year']) ?><?= $s['class_stream'] ? ' &middot; ' . e($s['class_stream']) : '' ?></small></td>
          <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($s['status']) ?></span></td>
          <td data-label="Updated"><?= e(format_date($s['updated_at'], 'd M Y')) ?></td>
          <td><a href="<?= url('/admin/alumni/story_view.php?id=' . (int) $s['id'] . '&page=' . $page) ?>" class="btn btn-ghost btn-sm">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="flex-between" style="margin-top:16px;">
      <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>" class="btn btn-ghost btn-sm">&larr; Prev</a><?php else: ?><span></span><?php endif; ?>
      <div style="display:flex;gap:6px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a href="?page=<?= $p ?>" class="btn btn-ghost btn-sm" style="<?= $p === $page ? 'background:var(--color-primary);color:#fff;' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </div>
      <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>" class="btn btn-ghost btn-sm">Next &rarr;</a><?php else: ?><span></span><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php else: ?>
    <p class="form-note">No alumni stories yet.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>