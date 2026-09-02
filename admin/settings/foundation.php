<?php
/**
 * admin/settings/foundation.php
 * Homepage "More than academic success" section ("Our Foundation").
 *
 * Comprises a visible badge/heading, an image (left) and a long-form body of
 * text (right, shown with a "Show more / Show less" toggle on the homepage).
 * Content is intended to run to 1000+ characters, so the save is hard-gated
 * on that length. Image is optional — a placeholder icon is shown otherwise.
 *
 * Values are stored in school_settings:
 *   foundation_title   — the heading text
 *   foundation_content — the long body copy (min 1000 chars)
 *   foundation_image   — uploaded image stored as a root-relative path
 */
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$pageTitle = 'Our Foundation Section';
$activeSidebar = 'settings';
$errors = [];

// ---- Load current values ----
try {
    $rows = db_query('SELECT setting_key, setting_value FROM school_settings WHERE setting_key LIKE \'foundation_%\'')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Load foundation settings failed: ' . $e->getMessage());
    $rows = [];
}
$values = ['foundation_title' => '', 'foundation_content' => '', 'foundation_image' => ''];
foreach ($rows as $row) {
    $values[$row['setting_key']] = $row['setting_value'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['foundation_title'] ?? '');
    $content = trim($_POST['foundation_content'] ?? '');
    $action = $_POST['action'] ?? 'save';

    // Handle image upload first (may be absent on a plain text save).
    $image = handle_upload('foundation_image', 'foundation', ALLOWED_IMAGE_TYPES);
    if (!empty($_FILES['foundation_image']) && $_FILES['foundation_image']['error'] !== UPLOAD_ERR_NO_FILE && $image === null) {
        $errors[] = 'The image could not be uploaded. Please use a valid JPEG, PNG, or WEBP image (max 5MB).';
    }

    // Validation.
    if ($title === '') {
        $errors[] = 'A heading is required.';
    }
    if (mb_strlen((string) $title) > 120) {
        $errors[] = 'Heading must be 120 characters or fewer.';
    }
    $charCount = mb_strlen($content);
    if ($charCount < 1000) {
        $errors[] = 'Content must be at least 1,000 characters long (currently ' . $charCount . '). Write more to describe the school\'s character and values.';
    }
    if (($_POST['action'] ?? '') === 'remove_image') {
        // Explicit removal request: ignore the 1,000-char gate and just clear the image.
        $errors = [];
        $values['foundation_image'] = '';
        try {
            db_query('UPDATE school_settings SET setting_value = \'\' WHERE setting_key = \'foundation_image\'');
            audit('update', 'school_settings', null, 'Foundation image removed');
            flash_set('success', 'Foundation image removed.');
        } catch (Throwable $e) {
            khs_log('database', 'Foundation image remove failed: ' . $e->getMessage());
            $errors[] = 'Could not remove the image.';
        }
        redirect('/admin/settings/foundation.php');
    }

    if (!$errors) {
        try {
            foreach (['foundation_title' => $title, 'foundation_content' => $content] as $key => $value) {
                $exists = db_query('SELECT id FROM school_settings WHERE setting_key = ?', [$key])->fetch();
                if ($exists) {
                    db_query('UPDATE school_settings SET setting_value = ? WHERE setting_key = ?', [$value, $key]);
                } else {
                    db_query('INSERT INTO school_settings (setting_key, setting_value) VALUES (?, ?)', [$key, $value]);
                }
            }
            if ($image !== null) {
                $exists = db_query('SELECT id FROM school_settings WHERE setting_key = \'foundation_image\'')->fetch();
                if ($exists) {
                    db_query('UPDATE school_settings SET setting_value = ? WHERE setting_key = \'foundation_image\'', [$image]);
                } else {
                    db_query('INSERT INTO school_settings (setting_key, setting_value) VALUES (\'foundation_image\', ?)', [$image]);
                }
            }
            audit('update', 'school_settings', null, 'Foundation section updated');
            flash_set('success', 'Foundation section saved.');
            redirect('/admin/settings/foundation.php');
        } catch (Throwable $e) {
            khs_log('database', 'Foundation save failed: ' . $e->getMessage());
            $errors[] = 'Could not save the foundation section. The error has been logged.';
        }
    }
    $values['foundation_title'] = $title;
    $values['foundation_content'] = $content;
    if ($image !== null) {
        $values['foundation_image'] = $image;
    }
}

require __DIR__ . '/../../includes/admin_header.php';
$currentImage = (string) ($values['foundation_image'] ?? '');
$currentCount = mb_strlen((string) ($values['foundation_content'] ?? ''));
?>
<div class="panel">
  <div class="panel-head"><h3>Our Foundation — "More than academic success"</h3><a href="<?= url('/index.php#foundation') ?>" class="card-link" target="_blank" rel="noopener">View on site &rarr;</a></div>
  <p class="form-note">Edits update the public homepage immediately. The image sits on the left and the content on the right with a "Show more / Show less" toggle.</p>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:720px;">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="foundation_title">Heading</label>
      <input id="foundation_title" name="foundation_title" type="text" value="<?= e($values['foundation_title'] ?? '') ?>" maxlength="120" required>
    </div>
    <div class="form-group">
      <label for="foundation_content">Content (minimum 1,000 characters)</label>
      <textarea id="foundation_content" name="foundation_content" rows="18"><?= e($values['foundation_content'] ?? '') ?></textarea>
      <p class="form-note" style="margin-top:4px;">Current length: <strong id="foundation-count"><?= e($currentCount) ?></strong> characters (minimum 1,000). Separate paragraphs with a blank line.</p>
    </div>
    <div class="form-group">
      <label for="foundation_image">Image (shown on the left)</label>
      <?php if ($currentImage): ?>
        <div style="margin-bottom:10px;">
          <img src="<?= e(upload_url($currentImage)) ?>" alt="Foundation image preview" style="max-width:300px;max-height:180px;border-radius:var(--radius-sm);border:1px solid var(--color-border);">
          <button type="submit" name="action" value="remove_image" class="btn btn-sm btn-ghost" style="color:var(--color-danger);" onclick="return confirm('Remove this image?')">Remove image</button>
        </div>
      <?php endif; ?>
      <input id="foundation_image" name="foundation_image" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <button type="submit" name="action" value="save" class="btn btn-primary">Save Foundation Section</button>
  </form>
</div>
<script>
  (function () {
    var ta = document.getElementById('foundation_content');
    var count = document.getElementById('foundation-count');
    if (ta && count) {
      var update = function () {
        count.textContent = ta.value.length;
        count.style.color = ta.value.length < 1000 ? 'var(--color-danger)' : 'var(--color-success)';
      };
      ta.addEventListener('input', update);
      update();
    }
  })();
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>