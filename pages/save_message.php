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

    // In-app admin bell notification (no email side-effects here — the branded
    // email is sent explicitly below so the school gets one, styled copy).
    try {
        db_query(
            'INSERT INTO notifications (type, title, body, link, target_role) VALUES (?, ?, ?, ?, ?)',
            ['message', 'New contact message: ' . mb_substr($subject, 0, 100), "From: $name <{$email}>\n" . $phone, '/admin/messages/list.php', null]
        );
    } catch (Throwable $e) {
        khs_log('database', 'Contact message notification insert failed: ' . $e->getMessage());
    }

    // Branded HTML email to the school mailbox (NOTIFY_EMAIL) with full details.
    send_contact_message_email($name, $email, $phone, $subject, $message);

    // Acknowledgement email to the submitter.
    send_contact_acknowledgement_email($name, $email, $subject);

    flash_set('success', 'Thank you — your message has been received. We will respond within two working days.');
} catch (Throwable $e) {
    khs_log('database', 'Contact message insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong sending your message. Please try again shortly.');
}

redirect('/pages/contact.php');
