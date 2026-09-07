<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager', 'content_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

try {
    $assignment = db_query('SELECT * FROM assignments WHERE id = ?', [$id])->fetch();
    if ($assignment) {
        db_query('DELETE FROM assignments WHERE id = ?', [$id]);

        if (!empty($assignment['file_path'])) {
            $file = realpath(BASE_PATH . str_replace('\\', '/', $assignment['file_path']));
            $uploadsRoot = realpath(UPLOAD_PATH);
            if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                @unlink($file);
            }
        }

        audit('delete', 'assignments', $id, "{$assignment['subject']} Y{$assignment['year']} T{$assignment['term']}: {$assignment['title']}");
        flash_set('success', "Assignment \"{$assignment['title']}\" deleted.");
    } else {
        flash_set('error', 'Assignment not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Assignment delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the assignment. The error has been logged.');
}

redirect('/admin/assignments/list.php');