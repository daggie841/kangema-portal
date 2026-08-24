<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'academic_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $record = db_query('SELECT year FROM academic_performance WHERE id = ?', [$id])->fetch();
    if ($record) {
        db_query('DELETE FROM academic_performance WHERE id = ?', [$id]);
        audit('delete', 'academic_performance', $id, "Year {$record['year']}");
        flash_set('success', 'Record deleted.');
    } else {
        flash_set('error', 'Record not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Performance delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the record. The error has been logged.');
}
redirect('/admin/academics/performance_list.php');
