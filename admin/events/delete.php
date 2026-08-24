<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $event = db_query('SELECT name FROM events WHERE id = ?', [$id])->fetch();
    if ($event) {
        db_query('DELETE FROM events WHERE id = ?', [$id]);
        audit('delete', 'events', $id, $event['name']);
        flash_set('success', 'Event deleted.');
    } else {
        flash_set('error', 'Event not found.');
    }
} catch (Throwable $e) {
    khs_log('database', 'Event delete failed: ' . $e->getMessage());
    flash_set('error', 'Could not delete the event. The error has been logged.');
}
redirect('/admin/events/list.php');
