<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'New Blog Post';
$activeSidebar = 'blogs';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $excerpt = clean($_POST['excerpt'] ?? '');
    $seoTitle = clean($_POST['seo_title'] ?? '');
    $seoDescription = clean($_POST['seo_description'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['draft', 'published'], true) ? $_POST['status'] : 'draft';
    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;

    if ($title === '') {
        $errors[] = 'Title is required.';
    }

    $featuredImage = handle_upload('featured_image', 'blogs', ALLOWED_IMAGE_TYPES);

    $blockTypes = $_POST['block_type'] ?? [];
    $blockTexts = $_POST['block_text'] ?? [];
    $blockAlts = $_POST['block_alt'] ?? [];
    $blockCaptions = $_POST['block_caption'] ?? [];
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
        $slug = slugify($title) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $blocksJson = json_encode($contentBlocks, JSON_UNESCAPED_UNICODE);

        try {
            db_query(
                'INSERT INTO blogs (title, slug, excerpt, content_blocks, featured_image, author_id, status, seo_title, seo_description, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$title, $slug, $excerpt ?: null, $blocksJson, $featuredImage, current_user()['id'], $status, $seoTitle ?: null, $seoDescription ?: null, $publishedAt]
            );
            audit('create', 'blogs', (int) db()->lastInsertId(), $title);
            if ($status === 'published') {
                nl_notify("New blog post: {$title}", "Kangema High School published a new blog post:\n\n{$title}\n\n{$excerpt}\n\nRead it on the school blog.");
            }
            flash_set('success', 'Blog post created.');
            redirect('/admin/blogs/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Blog insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the post. The error has been logged.';
        }
    }
}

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
.img-preview{max-width:200px;border-radius:8px;margin-top:8px;display:none;}
.add-block-bar{display:flex;gap:8px;margin-bottom:20px;}
</style>
<div class="panel">
  <div class="panel-head"><h3>New Blog Post</h3><a href="<?= url('/admin/blogs/list.php') ?>" class="card-link">&larr; Back to list</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" id="blogForm">
    <?= csrf_field() ?>
    <div class="form-group"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="150" required value="<?= e($_POST['title'] ?? '') ?>"></div>
    <div class="form-group"><label for="excerpt">Excerpt (summary for cards)</label><textarea id="excerpt" name="excerpt" rows="2" maxlength="300"><?= e($_POST['excerpt'] ?? '') ?></textarea></div>
    <div class="form-group"><label for="featured_image">Featured Image (thumbnail)</label><input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#fiPreview"><img id="fiPreview" class="img-preview" style="display:none;max-width:220px;margin-top:10px;border-radius:8px;"></div>

    <div class="form-group">
      <label>Content Blocks</label>
      <div class="add-block-bar">
        <button type="button" class="btn btn-ghost btn-sm" onclick="addBlock('text')">+ Text Block</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="addBlock('image')">+ Image Block</button>
      </div>
      <div id="blocksContainer"></div>
    </div>

    <div class="form-row">
      <div class="form-group"><label for="seo_title">SEO Title (optional)</label><input id="seo_title" name="seo_title" type="text" maxlength="70"></div>
      <div class="form-group"><label for="seo_description">SEO Description (optional)</label><input id="seo_description" name="seo_description" type="text" maxlength="160"></div>
    </div>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="draft">Draft</option>
        <option value="published">Published</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Save Post</button>
  </form>
</div>
<script>
let blockIndex = 0;
function addBlock(type, data) {
  data = data || {};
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
    html += '<div><input type="file" name="block_img_' + idx + '" accept="image/jpeg,image/png,image/webp" onchange="previewBlockImg(this,' + idx + ')">';
    if (data.src) { html += '<img class="img-preview" id="bprev_' + idx + '" src="' + data.src + '" style="display:block;max-width:200px;margin-top:8px;border-radius:8px;">'; }
    else { html += '<img class="img-preview" id="bprev_' + idx + '">'; }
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
  row.querySelectorAll('textarea,input[type=text]').forEach(function(el) {
    if (el.name.indexOf('block_text') !== -1) data.content = el.value;
    if (el.name.indexOf('block_alt') !== -1) data.alt = el.value;
    if (el.name.indexOf('block_caption') !== -1) data.caption = el.value;
  });
  removeBlock(row.querySelector('.block-actions button:last-child'));
  addBlock(type, data);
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
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
