<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Edit News Article';
$activeSidebar = 'news';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $categories = db_query('SELECT id, name FROM news_categories ORDER BY name')->fetchAll();
    $article = db_query('SELECT * FROM news WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load news for edit failed: ' . $e->getMessage());
    $categories = []; $article = null;
}

if (!$article) {
    flash_set('error', 'Article not found.');
    redirect('/admin/news/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
    $seoTitle = clean($_POST['seo_title'] ?? '');
    $seoDescription = clean($_POST['seo_description'] ?? '');

    if ($title === '' || $content === '') {
        $errors[] = 'Title and content are required.';
    }

    if (!$errors) {
        $imagePath = $article['featured_image'];
        $newImage = handle_upload('featured_image', 'news', ALLOWED_IMAGE_TYPES);
        if ($newImage) {
            $imagePath = UPLOAD_URL . '/' . $newImage;
        }
        $publishedAt = $article['published_at'];
        if ($status === 'published' && !$publishedAt) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        try {
            db_query(
                'UPDATE news SET title=?, featured_image=?, content=?, category_id=?, status=?, seo_title=?, seo_description=?, published_at=? WHERE id=?',
                [$title, $imagePath, $content, $categoryId, $status, $seoTitle ?: null, $seoDescription ?: null, $publishedAt, $id]
            );
            audit('update', 'news', $id, $title);
            flash_set('success', 'Article updated successfully.');
            redirect('/admin/news/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'News update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the article. The error has been logged.';
        }
    }
    $article = array_merge($article, $_POST);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit: <?= e($article['title']) ?></h3><a href="<?= url('/admin/news/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" required value="<?= e($article['title']) ?>"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
          <option value="">— None —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $c['id'] == $article['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
          <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>Published</option>
          <option value="archived" <?= $article['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="featured_image">Featured Image</label>
      <?php if ($article['featured_image']): ?><img src="<?= e(upload_url($article['featured_image'])) ?>" style="max-width:220px;border-radius:8px;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#preview"><img id="preview" style="display:none;max-width:220px;margin-top:10px;border-radius:8px;">
    </div>
    <div class="form-group"><label for="content">Content</label><textarea id="content" name="content" rows="10" required><?= e($article['content']) ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="seo_title">SEO Title (optional)</label><input id="seo_title" name="seo_title" type="text" value="<?= e($article['seo_title'] ?? '') ?>"></div>
      <div class="form-group"><label for="seo_description">SEO Description (optional)</label><input id="seo_description" name="seo_description" type="text" value="<?= e($article['seo_description'] ?? '') ?>"></div>
    </div>
    <button type="submit" class="btn btn-primary">Update Article</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
