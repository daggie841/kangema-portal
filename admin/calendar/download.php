<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

$id = (int) ($_GET['id'] ?? 0);
try {
    $attachment = db_query('SELECT * FROM calendar_event_attachments WHERE id = ? LIMIT 1', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('calendar', 'Admin attachment lookup failed: ' . $e->getMessage());
    $attachment = null;
}
$event = $attachment ? cal_event((int) $attachment['event_id']) : null;
if (!$attachment || !$event || !cal_can_view_admin_event($event)) {
    http_response_code(404);
    exit('File not found.');
}

$rel = ltrim(str_replace('/uploads', '', (string) $attachment['file_path']), '/');
$base = realpath(UPLOAD_PATH . '/calendar');
$full = realpath(UPLOAD_PATH . '/' . $rel);
if (!$base || !$full || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
    http_response_code(404);
    exit('File not found.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string) $attachment['original_name']) . '"');
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($full);
exit;
