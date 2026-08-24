<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Gallery';
$activeSidebar = 'gallery';

try {
    $images = db_query(
        "SELECT g.id, g.title, g.image_path, gc.name AS category
         FROM gallery g LEFT JOIN gallery_categories gc ON gc.id = g.category_id
         ORDER BY g.created_at DESC"
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Admin gallery list query failed: ' . $e->getMessage());
    $images = [];
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Gallery (<?= count($images) ?> images)</h3><a href="<?= url('/admin/gallery/add.php') ?>" class="btn btn-primary btn-sm">+ Upload Photo</a></div>
  <?php if ($images): ?>
  <div class="card-grid cols-4">
    <?php foreach ($images as $img): ?>
      <div class="card">
        <div class="card-media"><img src="<?= e(upload_url($img['image_path'])) ?>" alt="<?= e($img['title']) ?>"></div>
        <div class="card-body" style="padding:14px;">
          <h3 style="font-size:0.92rem;margin-bottom:6px;"><?= e($img['title']) ?></h3>
          <span class="card-tag"><?= e($img['category'] ?? 'Uncategorised') ?></span>
          <div style="margin-top:10px;"><a href="<?= url('/admin/gallery/delete.php?id=') ?><?= (int) $img['id'] ?>" class="card-link" style="color:var(--color-danger);" data-confirm="Delete this photo?">Delete</a></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?><p class="form-note">No photos uploaded yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
