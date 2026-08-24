<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $h = db_query('SELECT title FROM school_history WHERE id = ?', [$id])->fetch();
    if ($h) {
        db_query('DELETE FROM school_history WHERE id = ?', [$id]);
        audit('delete', 'school_history', $id, $h['title']);
        flash_set('success', 'Milestone deleted.');
    } else {
        flash_set('error', 'Milestone not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'History delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the milestone. The error has been logged.');
}
redirect('/admin/leadership/list.php');
