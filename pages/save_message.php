<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/contact.php');
}
require_csrf();

// Honeypot spam trap — bots fill every field, humans never see this one.
if (!empty($_POST['website'])) {
    khs_log('security', 'Contact form honeypot triggered', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    redirect('/pages/contact.php'); // silently drop, no error shown to the bot
}

$name = clean($_POST['full_name'] ?? '');
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone = clean($_POST['phone'] ?? '');
$subject = clean($_POST['subject'] ?? '');
$message = clean($_POST['message'] ?? '');

if ($name === '' || !$email || $subject === '' || $message === '') {
    flash_set('error', 'Please fill in all required fields with a valid email address.');
    redirect('/pages/contact.php');
}

try {
    db_query(
        'INSERT INTO contact_messages (full_name, email, phone, subject, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
        [$name, $email, $phone ?: null, $subject, $message, $_SERVER['REMOTE_ADDR'] ?? null]
    );
    $messageId = (int) db()->lastInsertId();
    notify_admins('New contact message', "Subject: $subject\nFrom: $name <{$email}>", 'message', '/admin/messages/list.php');
    flash_set('success', 'Thank you — your message has been received. We will respond within two working days.');
} catch (Throwable $e) {
    khs_log('database', 'Contact message insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong sending your message. Please try again shortly.');
}

redirect('/pages/contact.php');
