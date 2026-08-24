<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

$pageTitle = 'Add Fee Entry';
$activeSidebar = 'finance';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formLevel = (int) ($_POST['form_level'] ?? 0);
    $year = (int) ($_POST['year'] ?? 0);
    $term = (int) ($_POST['term'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);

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

    if (!$errors) {
        try {
            $existing = db_query(
                'SELECT id FROM fees_structure WHERE form_level = ? AND year = ? AND term = ?',
                [$formLevel, $year, $term]
            )->fetch();
            if ($existing) {
                $errors[] = "An entry for Form {$formLevel}, Term {$term} of {$year} already exists. Edit it instead.";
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
            try {
                db_query(
                    'INSERT INTO fees_structure (form_level, year, term, amount, document_path) VALUES (?,?,?,?,?)',
                    [$formLevel, $year, $term, $amount, $document ? UPLOAD_URL . '/' . $document : null]
                );
                audit('create', 'fees_structure', (int) db()->lastInsertId(), "Form {$formLevel} Y{$year} T{$term} = {$amount}");
                flash_set('success', "Fee entry for Form {$formLevel}, Term {$term} of {$year} added.");
                redirect('/admin/finance/index.php?year=' . $year);
            } catch (Throwable $e) {
                khs_log('database', 'Fee insert failed: ' . $e->getMessage());
                if ($document) {
                    @unlink(UPLOAD_PATH . '/' . $document);
                }
                $errors[] = 'Could not save the fee entry. The error has been logged.';
            }
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Add Fee Entry</h3><a href="<?= url('/admin/finance/index.php') ?>" class="card-link">&larr; Back to finance</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" style="max-width:520px;">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group">
        <label for="form_level">Form Level</label>
        <select id="form_level" name="form_level" required>
          <?php for ($f = 1; $f <= 4; $f++): ?><option value="<?= $f ?>">Form <?= $f ?></option><?php endfor; ?>
        </select>
      </div>
      <div class="form-group"><label for="year">Year</label><input id="year" name="year" type="number" min="2000" max="<?= (int) date('Y') + 5 ?>" value="<?= e($_POST['year'] ?? date('Y')) ?>" required></div>
      <div class="form-group">
        <label for="term">Term</label>
        <select id="term" name="term" required>
          <option value="1">Term 1</option>
          <option value="2">Term 2</option>
          <option value="3">Term 3</option>
        </select>
      </div>
    </div>
    <div class="form-group"><label for="amount">Amount (KES)</label><input id="amount" name="amount" type="number" step="0.01" min="0.01" value="<?= e($_POST['amount'] ?? '') ?>" required></div>
    <div class="form-group">
      <label for="document">Fee Structure PDF (optional)</label>
      <input id="document" name="document" type="file" accept="application/pdf">
      <p class="form-note">PDF files only, max 5MB. Parents will be able to download it from the Finance page.</p>
    </div>
    <button type="submit" class="btn btn-primary">Save Fee Entry</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
