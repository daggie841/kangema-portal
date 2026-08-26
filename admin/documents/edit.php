<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager', 'content_manager']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

try {
    $doc = db_query(
        'SELECT d.*, c.name AS category FROM documents d
         LEFT JOIN document_categories c ON c.id = d.category_id WHERE d.id = ?',
        [$id]
    )->fetch();
    $categories = db_query('SELECT id, name FROM document_categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Document edit load failed: ' . $e->getMessage());
    $doc = null; $categories = [];
}

if (!$doc) {
    flash_set('error', 'Document not found.');
    redirect('/admin/documents/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'transition') {
        $to = $_POST['to_status'] ?? '';
        if (!in_array($to, wf_next('document', $doc['status']), true)) {
            $errors[] = 'That status change is not allowed from the current stage.';
        } else {
            if (wf_transition('document', $id, $to, [], clean($_POST['note'] ?? ''))) {
                flash_set('success', 'Document moved to "' . wf_label($to) . '".');
                redirect('/admin/documents/edit.php?id=' . $id);
            }
            $errors[] = 'The status change failed and has been logged.';
        }
    }

    if ($action === 'save') {
        $title = clean($_POST['title'] ?? '');
        if ($title === '') {
            $errors[] = 'A title is required.';
        } else {
            try {
                // Replacing the file of an approved/published document restarts its
                // pipeline at Reviewed with a bumped version — nothing stale stays live.
                $newFile = handle_upload('document_file', 'documents', ALLOWED_DOCUMENT_TYPES);
                $bumpedVersion = false;
                if ($newFile && in_array($doc['status'], ['reviewed', 'approved', 'published'], true)) {
                    $version = (int) $doc['version'] + 1;
                    $status = in_array($doc['status'], ['approved', 'published'], true) ? 'reviewed' : $doc['status'];
                    $publishedAt = $doc['status'] === 'published' ? null : $doc['published_at']; // re-approval will re-stamp
                    db_query(
                        'UPDATE documents SET file_path=?, version=?, status=?, published_at=? WHERE id=?',
                        [UPLOAD_URL . '/' . $newFile, $version, $status, $publishedAt, $id]
                    );
                    wf_transition('document', $id, 'reviewed', [], "New version v$version uploaded; re-review required.");
                    audit('upload_version', 'documents', $id, "v$version");
                    $bumpedVersion = true;
                }

                $reviewDate = clean($_POST['review_date'] ?? '');
                $expiryDate = clean($_POST['expiry_date'] ?? '');
                db_query(
                    'UPDATE documents SET title=?, category_id=?, access_level=?, description=?, review_date=?, expiry_date=? WHERE id=?',
                    [
                        $title,
                        (int) ($_POST['category_id'] ?? 0) ?: null,
                        in_array($_POST['access_level'] ?? '', ['public', 'staff', 'admin'], true) ? $_POST['access_level'] : 'staff',
                        clean($_POST['description'] ?? '') ?: null,
                        $reviewDate !== '' && strtotime($reviewDate) ? date('Y-m-d', strtotime($reviewDate)) : null,
                        $expiryDate !== '' && strtotime($expiryDate) ? date('Y-m-d', strtotime($expiryDate)) : null,
                        $id,
                    ]
                );
                audit('update', 'documents', $id, $title);
                flash_set('success', $bumpedVersion
                    ? 'New version saved. The document now awaits re-review before it can be published again.'
                    : 'Document details updated.');
                redirect('/admin/documents/edit.php?id=' . $id);
            } catch (Throwable $e) {
                khs_log('database', 'Document update failed: ' . $e->getMessage());
                $errors[] = 'Could not save the document. The error has been logged.';
            }
        }
    }

    $doc = db_query('SELECT * FROM documents WHERE id = ?', [$id])->fetch();
}

$pageTitle = 'Edit Document';
$activeSidebar = 'documents';
$nexts = wf_next('document', $doc['status']);
$history = wf_history('document', $id);
require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3><?= e($doc['title']) ?> <span style="font-weight:400;">(v<?= (int) $doc['version'] ?>)</span></h3>
    <div><?= wf_badge($doc['status']) ?> &nbsp;<a href="<?= url('/admin/documents/list.php') ?>" class="card-link">&larr; All documents</a></div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <div class="admin-grid-2" style="align-items:flex-start;">
    <div>
      <form method="post" enctype="multipart/form-data" style="max-width:640px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <input type="hidden" name="action" value="save">
        <div class="form-group"><label for="d-title">Title</label><input id="d-title" name="title" type="text" maxlength="120" required value="<?= e($doc['title']) ?>"></div>
        <div class="form-row">
          <div class="form-group">
            <label for="d-cat">Category</label>
            <select id="d-cat" name="category_id">
              <option value="">— None —</option>
              <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $doc['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="d-access">Access level</label>
            <select id="d-access" name="access_level">
              <?php foreach (['staff' => 'Staff (intranet)', 'public' => 'Public (website)', 'admin' => 'Admin only'] as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= $doc['access_level'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label for="d-review">Review due date</label><input id="d-review" name="review_date" type="date" value="<?= e($doc['review_date'] ?? '') ?>"></div>
          <div class="form-group"><label for="d-expiry">Expiry date</label><input id="d-expiry" name="expiry_date" type="date" value="<?= e($doc['expiry_date'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label for="d-desc">Description</label><textarea id="d-desc" name="description" rows="3" maxlength="200"><?= e($doc['description'] ?? '') ?></textarea></div>
        <div class="form-group">
          <label for="d-file">Replace PDF (current: <a href="<?= e(upload_url($doc['file_path'])) ?>" target="_blank" rel="noopener">view file</a>)</label>
          <input id="d-file" name="document_file" type="file" accept="application/pdf">
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
      <?php if ($nexts): ?>
      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Publishing pipeline</h3>
        <p class="form-note">Draft &rarr; Reviewed &rarr; Approved &rarr; Published &rarr; Archived. Uploading a replacement file to a published document returns it to Reviewed automatically.</p>
        <form method="post" style="margin-top:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="action" value="transition">
          <div class="form-row">
            <select name="to_status" style="flex:1;">
              <?php foreach ($nexts as $n): ?><option value="<?= e($n) ?>"><?= e(wf_label($n)) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Move</button>
          </div>
        </form>
      </div>
      <?php else: ?>
      <p class="form-note">This document is archived.</p>
      <?php endif; ?>

      <div class="form-panel" style="padding:22px;">
        <h3 style="font-size:1rem;margin-bottom:14px;">Status history</h3>
        <?= wf_history_html($history) ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
