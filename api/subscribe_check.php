<?php
/**
 * api/subscribe_check.php
 * Public JSON endpoint that reports whether an email is already on the
 * school's newsletter list. Used by the homepage subscribe form to tell an
 * existing subscriber they're already opted in (instead of silently
 * re-subscribing).
 *
 *   GET ?email=user@example.com  →  {"subscribed": true, "active": false}
 *
 * Read-only and idempotent, so no CSRF/auth is required.
 */
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$email = filter_var(trim($_GET['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';

if ($email === '' || strlen($email) > 150) {
    http_response_code(422);
    echo json_encode(['subscribed' => false, 'active' => false, 'error' => 'invalid_email']);
    exit;
}

try {
    $row = db_query('SELECT is_active FROM newsletter_subscribers WHERE email = ?', [$email])->fetch();
} catch (Throwable $e) {
    khs_log('database', 'subscribe_check failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['subscribed' => false, 'active' => false, 'error' => 'server_error']);
    exit;
}

if (!$row) {
    echo json_encode(['subscribed' => false, 'active' => false]);
    exit;
}

echo json_encode([
    'subscribed' => true,
    'active' => (int) $row['is_active'] === 1,
]);