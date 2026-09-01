<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Edit Blog Post';
$activeSidebar = 'blogs';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $post = db_query('SELECT * FROM blogs WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Load blog for edit failed: ' . $e->getMessage());
    $post = null;
}

if (!$post) {
    flash_set('error', 'Blog post not found.');
    redirect('/admin/blogs/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $excerpt = clean($_POST['excerpt'] ?? '');
    $seoTitle = clean($_POST['seo_title'] ?? '');
    $seoDescription = clean($_POST['seo_description'] ?? '');
    $requestedStatus = in_array($_POST['status'] ?? '', ['draft', 'published'], true) ? $_POST['status'] : 'draft';
    $publishedAt = $post['published_at'];
    if ($requestedStatus === 'published' && !$publishedAt) {
        $publishedAt = date('Y-m-d H:i:s');
    }

    if ($title === '') {
        $errors[] = 'Title is required.';
    }

    $featuredImage = $post['featured_image'];
    $newImage = handle_upload('featured_image', 'blogs', ALLOWED_IMAGE_TYPES);
    if ($newImage) {
        $featuredImage = $newImage;
    }

    $blockTypes = $_POST['block_type'] ?? [];
    $blockTexts = $_POST['block_text'] ?? [];
    $blockAlts = $_POST['block_alt'] ?? [];
    $blockCaptions = $_POST['block_caption'] ?? [];
    $blockExisting = $_POST['block_existing'] ?? [];
    $contentBlocks = [];

    foreach ($blockTypes as $bidx => $bType) {
        if ($bType === 'text') {
            $text = trim($blockTexts[$bidx] ?? '');
            if ($text !== '') {
                $contentBlocks[] = ['type' => 'text', 'content' => $text];
            }
        } elseif ($bType === 'image') {
            $inputName = 'block_img_' . $bidx;
            $imgPath = handle_upload($inputName, 'blogs', ALLOWED_IMAGE_TYPES);
            if (!$imgPath && !empty($blockExisting[$bidx])) {
                $imgPath = $blockExisting[$bidx];
            }
            if ($imgPath) {
                $alt = clean($blockAlts[$bidx] ?? '');
                $caption = clean($blockCaptions[$bidx] ?? '');
                $contentBlocks[] = ['type' => 'image', 'src' => $imgPath, 'alt' => $alt, 'caption' => $caption];
            }
        }
    }

    if (empty($contentBlocks) && !$featuredImage) {
        $errors[] = 'Add at least one content block or a featured image.';
    }

    if (!$errors) {
        $blocksJson = json_encode($contentBlocks, JSON_UNESCAPED_UNICODE);

        try {
            db_query(
                'UPDATE blogs SET title=?, excerpt=?, content_blocks=?, featured_image=?, status=?, seo_title=?, seo_description=?, published_at=? WHERE id=?',
                [$title, $excerpt ?: null, $blocksJson, $featuredImage, $requestedStatus, $seoTitle ?: null, $seoDescription ?: null, $publishedAt, $id]
            );
            audit('update', 'blogs', $id, $title);
            if ($requestedStatus === 'published') {
                nl_notify("Blog post updated: {$title}", "Kangema High School updated a blog post:\n\n{$title}\n\nRead the latest on the school blog.");
            }
            flash_set('success', 'Blog post updated.');
            redirect('/admin/blogs/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Blog update failed: ' . $e->getMessage());
            $errors[] = 'Could not update the post. The error has been logged.';
        }
    }
    $post = array_merge($post, $_POST);
    $post['content_blocks'] = $blocksJson ?? $post['content_blocks'];
}

$existingBlocks = json_decode($post['content_blocks'] ?? '[]', true) ?: [];

require __DIR__ . '/../../includes/admin_header.php';
?>
<style>
.block-row{background:var(--color-surface-alt);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:16px;margin-bottom:12px;position:relative;}
.block-row .block-head{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.block-row select{width:auto;}
.block-row textarea{width:100%;min-height:80px;}
.block-row .block-actions{position:absolute;top:12px;right:12px;display:flex;gap:6px;}
.block-row .block-actions button{background:none;border:1px solid var(--color-border);border-radius:6px;padding:2px 8px;cursor:pointer;font-size:0.85rem;}
.block-row .block-actions button:hover{background:var(--color-border);}
.img-preview{max-width:200px;border-radius:8px;margin-top:8px;}
.add-block-bar{display:flex;gap:8px;margin-bottom:20px;}
</style>
<div class="panel">
  <div class="panel-head"><h3>Edit: <?= e($post['title']) ?></h3><a href="<?= url('/admin/blogs/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" id="blogForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="150" required value="<?= e($post['title']) ?>"></div>
    <div class="form-group"><label for="excerpt">Excerpt (summary for cards)</label><textarea id="excerpt" name="excerpt" rows="2" maxlength="300"><?= e($post['excerpt'] ?? '') ?></textarea></div>
    <div class="form-group">
      <label for="featured_image">Featured Image (thumbnail)</label>
      <?php if ($post['featured_image']): ?><img src="<?= e(upload_url($post['featured_image'])) ?>" style="max-width:220px;border-radius:8px;margin-bottom:10px;display:block;"><?php endif; ?>
      <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#fiPreview"><img id="fiPreview" class="img-preview">
    </div>

    <div class="form-group">
      <label>Content Blocks</label>
      <div class="add-block-bar">
        <button type="button" class="btn btn-ghost btn-sm" onclick="addBlock('text')">+ Text Block</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="addBlock('image')">+ Image Block</button>
      </div>
      <div id="blocksContainer"></div>
    </div>

    <div class="form-row">
      <div class="form-group"><label for="seo_title">SEO Title (optional)</label><input id="seo_title" name="seo_title" type="text" maxlength="70" value="<?= e($post['seo_title'] ?? '') ?>"></div>
      <div class="form-group"><label for="seo_description">SEO Description (optional)</label><input id="seo_description" name="seo_description" type="text" maxlength="160" value="<?= e($post['seo_description'] ?? '') ?>"></div>
    </div>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
        <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Published</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Update Post</button>
  </form>
</div>
<script>
const existingBlocks = <?= json_encode($existingBlocks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let blockIndex = 0;
function addBlock(type, data, existingPath) {
  data = data || {};
  existingPath = existingPath || '';
  const idx = blockIndex++;
  const row = document.createElement('div');
  row.className = 'block-row';
  row.dataset.idx = idx;
  row.dataset.type = type;

  let html = '<div class="block-head">';
  html += '<select name="block_type[' + idx + ']" onchange="switchBlock(this,' + idx + ')">';
  html += '<option value="text"' + (type === 'text' ? ' selected' : '') + '>Text</option>';
  html += '<option value="image"' + (type === 'image' ? ' selected' : '') + '>Image</option>';
  html += '</select>';
  html += '<div class="block-actions">';
  html += '<button type="button" onclick="moveBlock(' + idx + ',-1)" title="Move up">&#9650;</button>';
  html += '<button type="button" onclick="moveBlock(' + idx + ',1)" title="Move down">&#9660;</button>';
  html += '<button type="button" onclick="removeBlock(this)" title="Remove">&#10005;</button>';
  html += '</div></div>';

  if (type === 'text') {
    html += '<textarea name="block_text[' + idx + ']" placeholder="Write your content here...">' + (data.content || '') + '</textarea>';
  } else {
    html += '<input type="hidden" name="block_existing[' + idx + ']" value="' + existingPath + '">';
    html += '<div><input type="file" name="block_img_' + idx + '" accept="image/jpeg,image/png,image/webp" onchange="previewBlockImg(this,' + idx + ')">';
    if (existingPath && !data.src) {
      html += '<img class="img-preview" id="bprev_' + idx + '" src="' + existingPath + '" style="display:block;max-width:200px;margin-top:8px;border-radius:8px;">';
    } else {
      html += '<img class="img-preview" id="bprev_' + idx + '">';
    }
    html += '</div>';
    html += '<input type="text" name="block_alt[' + idx + ']" placeholder="Alt text (accessibility)" maxlength="120" value="' + (data.alt || '') + '" style="margin-top:8px;">';
    html += '<input type="text" name="block_caption[' + idx + ']" placeholder="Caption (optional)" maxlength="200" value="' + (data.caption || '') + '" style="margin-top:6px;">';
  }
  row.innerHTML = html;
  document.getElementById('blocksContainer').appendChild(row);
}
function switchBlock(sel, idx) {
  const row = sel.closest('.block-row');
  const type = sel.value;
  const data = {content: '', src: '', alt: '', caption: ''};
  let existingPath = '';
  row.querySelectorAll('textarea,input[type=text]').forEach(function(el) {
    if (el.name.indexOf('block_text') !== -1) data.content = el.value;
    if (el.name.indexOf('block_alt') !== -1) data.alt = el.value;
    if (el.name.indexOf('block_caption') !== -1) data.caption = el.value;
  });
  const hidden = row.querySelector('input[name^="block_existing"]');
  if (hidden && hidden.value) existingPath = hidden.value;
  if (!data.src) {
    const prev = row.querySelector('img.img-preview');
    if (prev && prev.src) data.src = prev.src;
  }
  removeBlock(row.querySelector('.block-actions button:last-child'));
  addBlock(type, data, existingPath);
}
function removeBlock(btn) {
  btn.closest('.block-row').remove();
}
function moveBlock(idx, dir) {
  const rows = Array.from(document.querySelectorAll('#blocksContainer .block-row'));
  const cur = rows.find(r => parseInt(r.dataset.idx) === idx);
  if (!cur) return;
  const pos = rows.indexOf(cur);
  const target = pos + dir;
  if (target < 0 || target >= rows.length) return;
  const container = document.getElementById('blocksContainer');
  if (dir === -1) container.insertBefore(cur, rows[target]);
  else container.insertBefore(rows[target], cur);
}
function previewBlockImg(input, idx) {
  const preview = document.getElementById('bprev_' + idx);
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) { preview.src = e.target.result; preview.style.display = 'block'; };
    reader.readAsDataURL(input.files[0]);
  }
}
existingBlocks.forEach(function(b) {
  if (b.type === 'text') addBlock('text', b);
  else if (b.type === 'image') addBlock('image', b, b.src);
});
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
