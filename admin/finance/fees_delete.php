<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

// Accepts POST (CSRF-checked) or GET ?id= links, matching the
// admin/news/delete.php pattern used elsewhere in this project.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$backYear = null;

try {
    $fee = db_query('SELECT * FROM fees_structure WHERE id = ?', [$id])->fetch();
    if ($fee) {
        $backYear = (int) $fee['year'];
        db_query('DELETE FROM fees_structure WHERE id = ?', [$id]);

        // Remove the uploaded PDF from disk as well.
        if (!empty($fee['document_path'])) {
            $file = realpath(BASE_PATH . str_replace('\\', '/', $fee['document_path']));
            $uploadsRoot = realpath(UPLOAD_PATH);
            if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                @unlink($file);
            }
        }

        audit('delete', 'fees_structure', $id, "Form {$fee['form_level']} Y{$fee['year']} T{$fee['term']} = {$fee['amount']}");
        flash_set('success', "Fee entry for Form {$fee['form_level']}, Term {$fee['term']} of {$fee['year']} deleted.");
    } else {
        flash_set('error', 'Fee entry not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Fee delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the fee entry. The error has been logged.');
}

redirect('/admin/finance/index.php' . ($backYear ? '?year=' . $backYear : ''));
