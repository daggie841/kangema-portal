<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $l = db_query('SELECT full_name FROM leadership WHERE id = ?', [$id])->fetch();
    if ($l) {
        db_query('DELETE FROM leadership WHERE id = ?', [$id]);
        audit('delete', 'leadership', $id, $l['full_name']);
        flash_set('success', 'Profile deleted.');
    } else {
        flash_set('error', 'Profile not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Leadership delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the profile. The error has been logged.');
}
redirect('/admin/leadership/list.php');
