<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Add News Article';
$activeSidebar = 'news';
$errors = [];

try {
    $categories = db_query('SELECT id, name FROM news_categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load categories failed: ' . $e->getMessage());
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $content = clean($_POST['content'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $allowedStatuses = news_allowed_statuses();
    $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'draft';
    $seoTitle = clean($_POST['seo_title'] ?? '');
    $seoDescription = clean($_POST['seo_description'] ?? '');

    if ($title === '' || $content === '') {
        $errors[] = 'Title and content are required.';
    }

    if (!$errors) {
        $slug = slugify($title) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $image = handle_upload('featured_image', 'news', ALLOWED_IMAGE_TYPES);
        $imagePath = $image ?: null;

        try {
            db_query(
                'INSERT INTO news (title, slug, featured_image, content, author_id, category_id, status, seo_title, seo_description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$title, $slug, $imagePath, $content, current_user()['id'], $categoryId, 'draft', $seoTitle ?: null, $seoDescription ?: null]
            );
            $newId = (int) db()->lastInsertId();
            wf_record_intake('news', $newId);
            // Trusted publishers may fast-track straight through the pipeline.
            if ($status === 'review') {
                wf_transition('news', $newId, 'review', [], 'Submitted for review at creation');
            } elseif ($status === 'approved') {
                wf_transition('news', $newId, 'approved', [], 'Approved at creation');
            } elseif ($status === 'published') {
                wf_transition('news', $newId, 'approved', [], 'Published at creation');
                wf_transition('news', $newId, 'published', [], 'Published at creation');
            }
            audit('create', 'news', $newId, $title);
            if ($status === 'published') {
                nl_notify("New announcement: {$title}", "Kangema High School published a new announcement: \n\n{$title}\n\nRead it on the school website news section.");
            }
            flash_set('success', 'Article created successfully.');
            redirect('/admin/news/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'News insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the article. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add News Article</h3><a href="<?= url('/admin/news/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="120" required value="<?= e($_POST['title'] ?? '') ?>"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
          <option value="">— None —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="draft">Draft (save privately)</option>
          <option value="review">Submit for review</option>
          <?php if (has_role(['content_manager', 'super_admin'])): ?>
          <option value="approved">Approved</option>
          <option value="published">Published (live on site)</option>
          <?php endif; ?>
        </select>
        <?php if (!has_role(['content_manager', 'super_admin'])): ?><p class="form-note">Articles go live after a content manager approves them.</p><?php endif; ?>
      </div>
    </div>
    <div class="form-group"><label for="featured_image">Featured Image</label><input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#preview"><img id="preview" style="display:none;max-width:220px;margin-top:10px;border-radius:8px;"></div>
    <div class="form-group"><label for="content">Content</label><textarea id="content" name="content" rows="10" maxlength="5000" required><?= e($_POST['content'] ?? '') ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="seo_title">SEO Title (optional)</label><input id="seo_title" name="seo_title" type="text" maxlength="70"></div>
      <div class="form-group"><label for="seo_description">SEO Description (optional)</label><input id="seo_description" name="seo_description" type="text" maxlength="160"></div>
    </div>
    <button type="submit" class="btn btn-primary">Save Article</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
