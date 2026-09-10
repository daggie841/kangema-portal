<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['teacher']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/teacher/my_assignments.php');
}
require_csrf();

$uid = (int) current_user()['id'];
$id = (int) ($_POST['id'] ?? 0);

try {
    $assignment = db_query('SELECT * FROM assignments WHERE id = ? AND uploaded_by = ?', [$id, $uid])->fetch();
    if ($assignment) {
        db_query('DELETE FROM assignments WHERE id = ? AND uploaded_by = ?', [$id, $uid]);

        if (!empty($assignment['file_path'])) {
            $file = realpath(BASE_PATH . str_replace('\\', '/', $assignment['file_path']));
            $uploadsRoot = realpath(UPLOAD_PATH);
            if ($file && $uploadsRoot && strpos($file, $uploadsRoot) === 0) {
                @unlink($file);
            }
        }

        audit('delete', 'assignments', $id, "{$assignment['subject']} Y{$assignment['year']} T{$assignment['term']}: {$assignment['title']} (teacher: {$uid})");
        flash_set('success', "Assignment \"{$assignment['title']}\" deleted.");
    } else {
        flash_set('error', 'Assignment not found or you do not have permission to delete it.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Teacher delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the assignment. The error has been logged.');
}

redirect('/admin/teacher/my_assignments.php');