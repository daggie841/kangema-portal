<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'operations_manager']);

$id = (int) ($_GET['id'] ?? 0);

try {
    $asset = db_query('SELECT id, asset_tag, name FROM assets WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Asset delete load failed: ' . $e->getMessage());
    $asset = null;
}

if (!$asset) {
    flash_set('error', 'Asset not found.');
    redirect('/admin/assets/list.php');
}

try {
    // Linked maintenance reports keep their history: asset_id is SET NULL on delete.
    db_query('DELETE FROM assets WHERE id = ?', [$id]);
    audit('delete', 'assets', $id, $asset['asset_tag'] . ' — ' . $asset['name']);
    flash_set('success', "Asset {$asset['asset_tag']} removed from the register.");
} catch (Throwable $e) {
    khs_log('database', 'Asset delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not remove the asset. The error has been logged.');
}

redirect('/admin/assets/list.php');
