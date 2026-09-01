<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}
require_csrf();

// Honeypot spam trap
if (!empty($_POST['website'])) {
    khs_log('security', 'Newsletter honeypot triggered', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    redirect('/index.php');
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: null;

if (!$email || strlen($email) > 150) {
    flash_set('error', 'Please enter a valid email address.');
    redirect('/index.php');
}

try {
    // If already subscribed (active or inactive), just acknowledge quietly.
    $existing = db_query('SELECT id FROM newsletter_subscribers WHERE email = ?', [$email])->fetch();
    if ($existing) {
        db_query('UPDATE newsletter_subscribers SET is_active = 1, subscribed_at = CURRENT_TIMESTAMP WHERE id = ?', [(int) $existing['id']]);
        flash_set('success', 'You are already on the list — we will keep sending updates to ' . $email . '.');
    } else {
        db_query('INSERT INTO newsletter_subscribers (email, is_active) VALUES (?, 1)', [$email]);
        audit('create', 'newsletter_subscribers', (int) db()->lastInsertId(), $email);
        flash_set('success', 'Thank you! You are now subscribed to ' . setting('school_name') . ' updates.');
    }
    // set a cookie so the popup doesn't greet them again this session
    setcookie('nl_subscribed', '1', ['path' => '/', 'expires' => time() + 31536000, 'httponly' => true, 'samesite' => 'Lax']);
} catch (Throwable $e) {
    khs_log('database', 'Newsletter subscribe failed: ' . $e->getMessage());
    flash_set('error', 'Could not subscribe you right now. Please try again shortly.');
}

redirect('/index.php');