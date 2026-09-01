<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Edit Financial Report';
$activeSidebar = 'finance';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $doc = db_query('SELECT * FROM financial_documents WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('database', 'Financial report load failed: ' . $e->getMessage());
    $doc = null;
}

if (!$doc) {
    flash_set('error', 'Financial report not found.');
    redirect('/admin/finance/index.php#reports');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $period = clean($_POST['period'] ?? '');
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    $removeDocument = isset($_POST['remove_document']);

    if ($title === '') {
        $errors[] = 'Report title is required.';
    }
    if (mb_strlen((string) $title) > 180) {
        $errors[] = 'Title must be 180 characters or fewer.';
    }
    if (mb_strlen((string) $period) > 40) {
        $errors[] = 'Period must be 40 characters or fewer.';
    }

    if (!$errors) {
        $document = handle_upload('document', 'finance', ALLOWED_DOCUMENT_TYPES);
        if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE && !$document) {
            $errors[] = 'The report file must be a PDF (max 5MB).';
        }
    }

    if (!$errors) {
        $oldDocument = $doc['file_path'];
        $newPath = $doc['file_path'];
        if ($document) {
            $newPath = $document;
        } elseif ($removeDocument) {
            $newPath = null;
        }

        try {
            db_query(
                'UPDATE financial_documents SET title=?, period=?, file_path=?, is_public=? WHERE id=?',
                [$title, $period !== '' ? $period : null, $newPath, $isPublic, $id]
            );
            audit('update', 'financial_documents', $id, $title);
            if ($isPublic) {
                nl_notify("Financial report updated: {$title}", "Kangema High School updated a financial report:\n\n{$title}" . ($period !== '' ? "\nPeriod: {$period}" : '') . "\n\nSee the finance page for the latest.");
            }

            if (($document || $removeDocument) && $oldDocument && $oldDocument !== $newPath) {
                $file = realpath(BASE_PATH . str_replace('\\', '/', $oldDocument));
                $uploadsRoot = realpath(UPLOAD_PATH);
                if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                    @unlink($file);
                }
            }

            flash_set('success', 'Financial report "' . $title . '" updated.');
            redirect('/admin/finance/index.php#reports');
        } catch (Throwable $e) {
            khs_log('database', 'Financial report update failed: ' . $e->getMessage());
            if ($document) {
                @unlink(UPLOAD_PATH . '/' . $document);
            }
            $errors[] = 'Could not update the report. The error has been logged.';
        }
    }
    $doc = array_merge($doc, ['title' => $title, 'period' => $period, 'is_public' => $isPublic]);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit Financial Report</h3><a href="<?= url('/admin/finance/index.php#reports') ?>" class="card-link">&larr; Back to finance</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ((int) $doc['is_public'] === 0): ?><div class="alert show" style="background:var(--color-warning-tint);color:var(--color-warning);border:1px solid var(--color-warning);margin-bottom:16px;">This report is hidden from the public site.</div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
    <div class="form-group"><label for="r-title">Report Title</label><input id="r-title" name="title" type="text" maxlength="180" value="<?= e($doc['title']) ?>" required></div>
    <div class="form-group"><label for="r-period">Period (e.g. "Term 2 2025")</label><input id="r-period" name="period" type="text" maxlength="40" value="<?= e((string) $doc['period']) ?>" placeholder="e.g. Term 2 2025"></div>
    <div class="form-group">
      <label for="r-file">Replace PDF document</label>
      <input id="r-file" name="document" type="file" accept="application/pdf">
      <?php if ($doc['file_path']): ?><p class="form-note">Current: <a href="<?= e(upload_url($doc['file_path'])) ?>" target="_blank" rel="noopener" download="<?= e(download_filename($doc['title'], $doc['file_path'])) ?>">view current PDF</a>. PDF files only, max 5MB.</p><?php endif; ?>
    </div>
    <?php if ($doc['file_path']): ?>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="remove_document" value="1" style="width:auto;"> Remove current PDF
      </label>
    </div>
    <?php endif; ?>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="is_public" style="width:auto;" <?= (int) $doc['is_public'] === 1 ? 'checked' : '' ?>> Show on public site
      </label>
    </div>
    <button type="submit" class="btn btn-primary">Update Report</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>