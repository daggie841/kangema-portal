<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

$pageTitle = 'Edit Fee Entry';
$activeSidebar = 'finance';
$errors = [];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $fee = db_query('SELECT * FROM fees_structure WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('database', 'Fee load failed: ' . $e->getMessage());
    $fee = null;
}

if (!$fee) {
    flash_set('error', 'Fee entry not found.');
    redirect('/admin/finance/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formLevel = (int) ($_POST['form_level'] ?? 0);
    $year = (int) ($_POST['year'] ?? 0);
    $term = (int) ($_POST['term'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $removeDocument = isset($_POST['remove_document']);

    if ($formLevel < 1 || $formLevel > 4) {
        $errors[] = 'Form level must be between 1 and 4.';
    }
    if ($year < 2000 || $year > (int) date('Y') + 5) {
        $errors[] = 'Please provide a valid year.';
    }
    if (!in_array($term, [1, 2, 3], true)) {
        $errors[] = 'Term must be 1, 2 or 3.';
    }
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    }

    if (!$errors && ($formLevel !== (int) $fee['form_level'] || $year !== (int) $fee['year'] || $term !== (int) $fee['term'])) {
        try {
            $clash = db_query(
                'SELECT id FROM fees_structure WHERE form_level = ? AND year = ? AND term = ? AND id != ?',
                [$formLevel, $year, $term, $id]
            )->fetch();
            if ($clash) {
                $errors[] = "An entry for Form {$formLevel}, Term {$term} of {$year} already exists.";
            }
        } catch (Throwable $e) {
            khs_log('database', 'Fee duplicate check failed: ' . $e->getMessage());
            $errors[] = 'Could not verify the entry. The error has been logged.';
        }
    }

    if (!$errors) {
        // PDF documents only.
        $document = handle_upload('document', 'finance', ALLOWED_DOCUMENT_TYPES);
        if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE && !$document) {
            $errors[] = 'The fee structure file must be a PDF (max 5MB).';
        }

        if (!$errors) {
            $oldDocument = $fee['document_path'];
            $newPath = $fee['document_path'];
            if ($document) {
                $newPath = UPLOAD_URL . '/' . $document;   // replaces any existing PDF
            } elseif ($removeDocument) {
                $newPath = null;
            }

            try {
                db_query(
                    'UPDATE fees_structure SET form_level=?, year=?, term=?, amount=?, document_path=? WHERE id=?',
                    [$formLevel, $year, $term, $amount, $newPath, $id]
                );
                audit('update', 'fees_structure', $id, "Form {$formLevel} Y{$year} T{$term} = {$amount}");

                // Clean up the replaced/removed file from disk.
                if (($document || $removeDocument) && $oldDocument && $oldDocument !== $newPath) {
                    $file = realpath(BASE_PATH . str_replace('\\', '/', $oldDocument));
                    $uploadsRoot = realpath(UPLOAD_PATH);
                    if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                        @unlink($file);
                    }
                }

                flash_set('success', "Fee entry for Form {$formLevel}, Term {$term} of {$year} updated.");
                redirect('/admin/finance/index.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Fee update failed: ' . $e->getMessage());
                if ($document) {
                    @unlink(UPLOAD_PATH . '/' . $document);
                }
                $errors[] = 'Could not update the fee entry. The error has been logged.';
            }
        }
    }
    $fee = array_merge($fee, ['form_level' => $formLevel, 'year' => $year, 'term' => $term, 'amount' => $amount]);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit Fee Entry</h3><a href="<?= url('/admin/finance/index.php') ?>" class="card-link">&larr; Back to finance</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:520px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $fee['id'] ?>">
    <div class="form-row">
      <div class="form-group">
        <label for="form_level">Form Level</label>
        <select id="form_level" name="form_level" required>
          <?php for ($f = 1; $f <= 4; $f++): ?><option value="<?= $f ?>" <?= (int) $fee['form_level'] === $f ? 'selected' : '' ?>>Form <?= $f ?></option><?php endfor; ?>
        </select>
      </div>
      <div class="form-group"><label for="year">Year</label><input id="year" name="year" type="number" min="2000" max="<?= (int) date('Y') + 5 ?>" value="<?= e($fee['year']) ?>" required></div>
      <div class="form-group">
        <label for="term">Term</label>
        <select id="term" name="term" required>
          <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= (int) $fee['term'] === $t ? 'selected' : '' ?>>Term <?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label for="amount">Amount (KES)</label><input id="amount" name="amount" type="number" step="0.01" min="0.01" value="<?= e(number_format((float) $fee['amount'], 2, '.', '')) ?>" required></div>
    <div class="form-group">
      <label for="document">Replace Fee Structure PDF</label>
      <input id="document" name="document" type="file" accept="application/pdf">
      <p class="form-note">PDF files only, max 5MB. Uploading a new file replaces the current one.</p>
    </div>
    <?php if ($fee['document_path']): ?>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;font-weight:400;color:var(--color-text-muted);">
        <input type="checkbox" name="remove_document" value="1" style="width:auto;"> Remove current PDF
        (<a href="<?= e(upload_url($fee['document_path'])) ?>" target="_blank" rel="noopener" download="<?= e(download_filename('Form ' . (int) $fee['form_level'] . ' ' . ($termLabel[(int) $fee['term']] ?? ('Term ' . $fee['term'])) . ' ' . (int) $fee['year'] . ' Fees', $fee['document_path'])) ?>">view current</a>)
      </label>
    </div>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary">Update Fee Entry</button>
  </form>

  <hr style="border:none;border-top:1px solid var(--color-border);margin:24px 0;">
  <form method="post" action="<?= url('/admin/finance/fees_delete.php') ?>" onsubmit="return confirm('Delete this fee entry permanently?');">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $fee['id'] ?>">
    <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--color-danger);">Delete this entry</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
