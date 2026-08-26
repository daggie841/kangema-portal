<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager', 'content_manager']);

$pageTitle = 'Upload Document';
$activeSidebar = 'documents';
$errors = [];

try {
    $categories = db_query('SELECT id, name FROM document_categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Document categories query failed: ' . $e->getMessage());
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $accessLevel = in_array($_POST['access_level'] ?? '', ['public', 'staff', 'admin'], true) ? $_POST['access_level'] : 'staff';
    $reviewDate = clean($_POST['review_date'] ?? '');
    $expiryDate = clean($_POST['expiry_date'] ?? '');

    if ($title === '') {
        $errors[] = 'A title is required.';
    }
    $filePath = handle_upload('document_file', 'documents', ALLOWED_DOCUMENT_TYPES);
    if (!$filePath) {
        $errors[] = 'Please attach a PDF file (max 5 MB).';
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO documents (title, category_id, owner_id, file_path, version, status, access_level, description, review_date, expiry_date)
                 VALUES (?, ?, ?, ?, 1, \'draft\', ?, ?, ?, ?)',
                [
                    $title, $categoryId, current_user()['id'] ?? null,
                    UPLOAD_URL . '/' . $filePath,
                    $accessLevel, $description ?: null,
                    $reviewDate !== '' && strtotime($reviewDate) ? date('Y-m-d', strtotime($reviewDate)) : null,
                    $expiryDate !== '' && strtotime($expiryDate) ? date('Y-m-d', strtotime($expiryDate)) : null,
                ]
            );
            $newId = (int) db()->lastInsertId();
            wf_record_intake('document', $newId);
            audit('create', 'documents', $newId, $title);
            flash_set('success', "Document \"{$title}\" uploaded as a draft. Send it for review when ready.");
            redirect('/admin/documents/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Document insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the document. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Upload a New Document</h3><a href="<?= url('/admin/documents/list.php') ?>" class="card-link">&larr; Back to documents</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" style="max-width:640px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="d-title">Title</label><input id="d-title" name="title" type="text" maxlength="120" required value="<?= e($title ?? '') ?>"></div>
    <div class="form-row">
      <div class="form-group">
        <label for="d-cat">Category</label>
        <select id="d-cat" name="category_id">
          <option value="">— None —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="d-access">Access level</label>
        <select id="d-access" name="access_level">
          <option value="staff">Staff (intranet)</option>
          <option value="public">Public (website)</option>
          <option value="admin">Admin only</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="d-review">Review due date (optional)</label><input id="d-review" name="review_date" type="date"></div>
      <div class="form-group"><label for="d-expiry">Expiry date (optional)</label><input id="d-expiry" name="expiry_date" type="date"></div>
    </div>
    <div class="form-group"><label for="d-desc">Description</label><textarea id="d-desc" name="description" rows="3" maxlength="200"></textarea></div>
    <div class="form-group"><label for="d-file">PDF file</label><input id="d-file" name="document_file" type="file" accept="application/pdf" required></div>
    <button type="submit" class="btn btn-primary">Upload Document</button>
    <p class="form-note">New uploads start as Draft and follow the pipeline: Draft &rarr; Reviewed &rarr; Approved &rarr; Published. Only published public documents appear on the website.</p>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
