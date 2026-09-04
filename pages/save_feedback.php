<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/feedback.php');
}
require_csrf();

// Honeypot spam trap
if (!empty($_POST['website'])) {
    khs_log('security', 'Feedback form honeypot triggered', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    redirect('/pages/feedback.php');
}

$type = in_array($_POST['type'] ?? '', ['complaint', 'compliment', 'suggestion'], true) ? $_POST['type'] : 'complaint';
$subject = clean($_POST['subject'] ?? '');
$message = clean($_POST['message'] ?? '');
$anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
$name = $anonymous ? null : (clean($_POST['submitter_name'] ?? '') ?: null);
$email = filter_var(trim($_POST['contact_email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: null;
$phone = clean($_POST['contact_phone'] ?? '') ?: null;

if ($subject === '' || $message === '' || (!$anonymous && $name === null)) {
    flash_set('error', 'Please provide a subject, the details, and your name (or tick anonymous).');
    redirect('/pages/feedback.php');
}
if (!$anonymous && $name !== null && !$email) {
    flash_set('error', 'Please provide a valid email address so we can update you, or submit anonymously.');
    redirect('/pages/feedback.php');
}

try {
    // Unique tracking code, retried on the unlikely duplicate-key collision.
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = make_reference_code('FB');
        try {
            db_query(
                'INSERT INTO feedback_submissions (tracking_code, type, subject, message, is_anonymous, submitter_name, contact_email, contact_phone, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $type, $subject, $message, $anonymous, $name, $email, $phone, $_SERVER['REMOTE_ADDR'] ?? null]
            );
            break;
        } catch (RuntimeException $e) {
            if ($attempt === 4) throw $e; // give up and surface below
        }
    }
    wf_record_intake('feedback', (int) db()->lastInsertId());
    notify_admins_bell(
        "New $type received",
        "Subject: $subject\nTracking code: $code\n" . ($anonymous ? 'Submitted anonymously.' : "From: $name <" . ($email ?? 'no email') . '>'),
        'feedback',
        '/admin/feedback/list.php'
    );
    send_feedback_email($type, $subject, $code, (bool) $anonymous, $name, $email, $phone, $message);
    if (!$anonymous && $email !== null) {
        send_feedback_acknowledgement_email($email, $code, $type);
    }
    flash_set('success', "Your submission has been received. Your tracking code is {$code} — keep it safe to follow progress on this page.");
} catch (Throwable $e) {
    khs_log('database', 'Feedback insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong submitting your feedback. Please try again shortly.');
}

redirect('/pages/feedback.php');
