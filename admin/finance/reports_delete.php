<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'finance_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $doc = db_query('SELECT id, title, file_path FROM financial_documents WHERE id = ?', [$id])->fetch();
        if ($doc) {
            db_query('DELETE FROM financial_documents WHERE id = ?', [$id]);
            audit('delete', 'financial_documents', $id, $doc['title']);
            if ($doc['file_path']) {
                $file = realpath(BASE_PATH . str_replace('\\', '/', $doc['file_path']));
                $uploadsRoot = realpath(UPLOAD_PATH);
                if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                    @unlink($file);
                }
            }
            flash_set('success', 'Financial report "' . $doc['title'] . '" deleted.');
            redirect('/admin/finance/index.php#reports');
        }
        flash_set('error', 'Financial report not found.');
    } catch (Throwable $e) {
        khs_log('database', 'Financial report delete failed: ' . $e->getMessage());
        flash_set('error', 'Could not delete the report. The error has been logged.');
    }
} else {
    flash_set('error', 'Invalid request.');
}

redirect('/admin/finance/index.php#reports');