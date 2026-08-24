<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $img = db_query('SELECT title, image_path FROM gallery WHERE id = ?', [$id])->fetch();
    if ($img) {
        db_query('DELETE FROM gallery WHERE id = ?', [$id]);
        // Best-effort remove the physical file (not fatal if it fails)
        $path = UPLOAD_PATH . str_replace(UPLOAD_URL, '', $img['image_path']);
        if (is_file($path)) { @unlink($path); }
        audit('delete', 'gallery', $id, $img['title']);
        flash_set('success', 'Photo deleted.');
    } else {
        flash_set('error', 'Photo not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Gallery delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the photo. The error has been logged.');
}
redirect('/admin/gallery/list.php');
