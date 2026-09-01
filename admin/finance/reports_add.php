<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

require_once __DIR__ . '/../../email/newsletter.php';

$pageTitle = 'Add Financial Report';
$activeSidebar = 'finance';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = clean($_POST['title'] ?? '');
    $period = clean($_POST['period'] ?? '');
    $isPublic = isset($_POST['is_public']) ? 1 : 0;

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
        $filePath = handle_upload('document', 'finance', ALLOWED_DOCUMENT_TYPES);
        if (!$filePath) {
            $errors[] = 'Please attach a PDF file (max 5 MB).';
        }
    }

    if (!$errors) {
        try {
            db_query(
                'INSERT INTO financial_documents (title, period, file_path, is_public) VALUES (?,?,?,?)',
                [$title, $period !== '' ? $period : null, $filePath, $isPublic]
            );
            $newId = (int) db()->lastInsertId();
            audit('create', 'financial_documents', $newId, $title);
            if ($isPublic) {
                nl_notify("Financial report published: {$title}", "Kangema High School published a financial report:\n\n{$title}" . ($period !== '' ? "\nPeriod: {$period}" : '') . "\n\nDownload it from the finance page.");
            }
            flash_set('success', 'Financial report "' . $title . '" added.');
            redirect('/admin/finance/index.php#reports');
        } catch (Throwable $e) {
            khs_log('database', 'Financial report insert failed: ' . $e->getMessage());
            if ($filePath) {
                @unlink(UPLOAD_PATH . '/' . $filePath);
            }
            $errors[] = 'Could not save the report. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add Financial Report</h3><a href="<?= url('/admin/finance/index.php#reports') ?>" class="card-link">&larr; Back to finance</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:560px;">
    <?= csrf_field() ?>
    <div class="form-group"><label for="r-title">Report Title</label><input id="r-title" name="title" type="text" maxlength="180" value="<?= e($_POST['title'] ?? '') ?>" required></div>
    <div class="form-group"><label for="r-period">Period (e.g. "Term 2 2025")</label><input id="r-period" name="period" type="text" maxlength="40" value="<?= e($_POST['period'] ?? '') ?>" placeholder="e.g. Term 2 2025"></div>
    <div class="form-group"><label for="r-file">PDF document</label><input id="r-file" name="document" type="file" accept="application/pdf" required></div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="is_public" style="width:auto;" checked> Show on public site
      </label>
    </div>
    <button type="submit" class="btn btn-primary">Save Report</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>