<?php
require_once __DIR__ . '/../config/bootstrap.php';

// Allow GET (with token or email) or POST (with CSRF) for unsubscribe.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $email = trim($_COOKIE['nl_subscribed'] ?? '');
    $token = $_GET['token'] ?? '';
    $fromEmail = filter_var(trim($_GET['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
    if ($fromEmail !== '') {
        // Link from an update email (carries the subscriber's address).
        $email = $fromEmail;
    }
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Could not identify your subscription. Please try again or contact the school.');
        redirect('/index.php');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
} else {
    redirect('/index.php');
}

if (!$email || strlen($email) > 150) {
    flash_set('error', 'A valid email address is required to unsubscribe.');
    redirect('/index.php');
}

try {
    $existing = db_query('SELECT id FROM newsletter_subscribers WHERE email = ?', [$email])->fetch();
    if ($existing) {
        db_query('UPDATE newsletter_subscribers SET is_active = 0 WHERE id = ?', [(int) $existing['id']]);
        audit('update', 'newsletter_subscribers', (int) $existing['id'], 'Unsubscribed: ' . $email);
    }
    // Clear the device cookie so the sign-up strip can appear again.
    setcookie('nl_subscribed', '', ['path' => '/', 'expires' => time() - 3600, 'httponly' => true, 'samesite' => 'Lax']);
    unset($_COOKIE['nl_subscribed']);
    flash_set('success', 'You have been unsubscribed from ' . setting('school_name') . ' updates.');
} catch (Throwable $e) {
    khs_log('database', 'Newsletter unsubscribe failed: ' . $e->getMessage());
    flash_set('error', 'Could not unsubscribe you right now. Please try again shortly.');
}

redirect('/index.php');