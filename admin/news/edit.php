<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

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
    $allowedStatuses = news_allowed_statuses();
    $requestedStatus = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'draft';
    $seoTitle = clean($_POST['seo_title'] ?? '');
    $seoDescription = clean($_POST['seo_description'] ?? '');

    if ($title === '' || $content === '') {
        $errors[] = 'Title and content are required.';
    }

    if (!$errors) {
        $imagePath = $article['featured_image'];
        $newImage = handle_upload('featured_image', 'news', ALLOWED_IMAGE_TYPES);
        if ($newImage) {
            $imagePath = $newImage;
        }

        try {
            // Save content with the current status, then run any status
            // change through the pipeline so it is validated and logged.
            db_query(
                'UPDATE news SET title=?, featured_image=?, content=?, category_id=?, seo_title=?, seo_description=? WHERE id=?',
                [$title, $imagePath, $content, $categoryId, $seoTitle ?: null, $seoDescription ?: null, $id]
            );
            if ($requestedStatus !== $article['status']) {
                if (!wf_transition('news', $id, $requestedStatus, [], 'Changed via article editor')) {
                    $errors[] = 'That status change was rejected (illegal from "' . wf_label($article['status']) . '" or insufficient rights).';
                }
            }
            if (!$errors) {
                audit('update', 'news', $id, $title);
                // Effective status after this edit = the newly requested one (if
                // the transition was accepted) or the previous status.
                $effectiveStatus = ($requestedStatus !== $article['status']) ? $requestedStatus : $article['status'];
                if ($effectiveStatus === 'published') {
                    nl_notify("Announcement updated: {$title}", "Kangema High School updated the announcement:\n\n{$title}\n\nSee the latest on the school website news section.");
                }
                flash_set('success', 'Article updated successfully.');
                redirect('/admin/news/list.php');
            }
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
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="120" required value="<?= e($article['title']) ?>"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
          <option value="">— None —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $c['id'] == $article['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="status">Status — current: <?= wf_badge($article['status']) ?></label>
        <?php $allowedStatuses = news_allowed_statuses(); ?>
        <select id="status" name="status">
          <?php foreach ($allowedStatuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $article['status'] === $s ? 'selected' : '' ?>><?= in_array($s, wf_next('news', $article['status']), true) ? '→ ' : '' ?><?= e(wf_label($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="form-note">Pipeline: Draft &rarr; Review &rarr; Approved &rarr; Published &rarr; Archived. Only legal next steps are applied; everything else is rejected and logged.</p>
      </div>
    </div>
    <div class="form-group">
      <label for="featured_image">Featured Image</label>
      <?php if ($article['featured_image']): ?><img src="<?= e(upload_url($article['featured_image'])) ?>" style="max-width:220px;border-radius:8px;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#preview"><img id="preview" style="display:none;max-width:220px;margin-top:10px;border-radius:8px;">
    </div>
    <div class="form-group"><label for="content">Content</label><textarea id="content" name="content" rows="10" maxlength="5000" required><?= e($article['content']) ?></textarea></div>
    <div class="form-row">
      <div class="form-group"><label for="seo_title">SEO Title (optional)</label><input id="seo_title" name="seo_title" type="text" maxlength="70" value="<?= e($article['seo_title'] ?? '') ?>"></div>
      <div class="form-group"><label for="seo_description">SEO Description (optional)</label><input id="seo_description" name="seo_description" type="text" maxlength="160" value="<?= e($article['seo_description'] ?? '') ?>"></div>
    </div>
    <button type="submit" class="btn btn-primary">Update Article</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
