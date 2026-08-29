<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/alumni.php');
}
require_csrf();

$fullName = clean($_POST['full_name'] ?? '');
$gradYear = (int) ($_POST['graduation_year'] ?? 0);
$admYear = (int) ($_POST['admission_year'] ?? 0);
$classStream = clean($_POST['class_stream'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = clean($_POST['phone'] ?? '');
$note = clean($_POST['applied_note'] ?? '');

$errors = [];
if ($fullName === '' || !preg_match('/^[a-zA-Z][a-zA-Z\s.\'-]{2,100}$/', $fullName)) {
    $errors[] = 'Please enter your full name (letters only, at least 3 characters).';
}
if ($admYear < 1960 || $admYear > date('Y')) {
    $errors[] = 'Admission year must be between 1960 and ' . date('Y') . '.';
}
if ($gradYear < 1960 || $gradYear > date('Y')) {
    $errors[] = 'Graduation year must be between 1960 and ' . date('Y') . '.';
}
if ($gradYear < $admYear) {
    $errors[] = 'Graduation year cannot be before your admission year.';
}
if ($classStream !== '' && (mb_strlen($classStream) > 30 || !preg_match('/^[a-zA-Z0-9\s.,\'-]+$/', $classStream))) {
    $errors[] = 'Class/Stream looks invalid. Use plain text such as "Form 4 East".';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'Please enter a valid email address.';
}

if (!$errors) {
    try {
        $exists = db_query('SELECT id FROM alumni WHERE email = ?', [$email])->fetch();
        $hasLogin = db_query('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1', [$email, $email])->fetch();
        if ($exists) {
            $errors[] = 'An application with this email already exists. If your account was approved, sign in with the credentials you received.';
        } elseif ($hasLogin) {
            $errors[] = 'This email belongs to an existing school account. Please sign in with those credentials instead.';
        } else {
            db_query(
                'INSERT INTO alumni (full_name, graduation_year, admission_year, class_stream, email, phone, applied_note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$fullName, $gradYear, $admYear, $classStream ?: null, $email, $phone ?: null, $note ?: null]
            );
            audit('create', 'alumni', (int) db()->lastInsertId(), 'Application received for ' . $fullName);
            flash_set('success', 'Application received. The school will review it and email you your account once approved.');
            redirect('/pages/alumni.php');
        }
    } catch (Throwable $e) {
        khs_log('app', 'Alumni application save failed: ' . $e->getMessage());
        $errors[] = 'We could not submit your application. Please try again later.';
    }
}

if ($errors) {
    foreach ($errors as $err) {
        flash_set('error', $err);
    }
    redirect('/pages/alumni.php');
}