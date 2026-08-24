<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $f = db_query('SELECT name FROM facilities WHERE id = ?', [$id])->fetch();
    if ($f) {
        db_query('DELETE FROM facilities WHERE id = ?', [$id]);
        audit('delete', 'facilities', $id, $f['name']);
        flash_set('success', 'Facility deleted.');
    } else {
        flash_set('error', 'Facility not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Facility delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the facility. The error has been logged.');
}
redirect('/admin/facilities/list.php');
