<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admissions.php');
}
require_csrf();

// Honeypot spam trap — bots fill every field, humans never see this one.
if (!empty($_POST['website'])) {
    khs_log('security', 'Admissions form honeypot triggered', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    redirect('/pages/admissions.php');
}

$studentName = clean($_POST['student_name'] ?? '');
$dob = clean($_POST['date_of_birth'] ?? '');
$gender = in_array($_POST['gender'] ?? '', ['male', 'female'], true) ? $_POST['gender'] : null;
$currentSchool = clean($_POST['current_school'] ?? '');
$intendedForm = (int) ($_POST['intended_form'] ?? 0);
$intendedYear = (int) ($_POST['intended_year'] ?? 0);
$parentName = clean($_POST['parent_name'] ?? '');
$email = filter_var(trim($_POST['parent_email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone = clean($_POST['parent_phone'] ?? '');
$message = clean($_POST['message'] ?? '');

if ($studentName === '' || $parentName === '' || !$email || $message === '') {
    flash_set('error', 'Please fill in the student name, parent/guardian name, a valid email and your questions.');
    redirect('/pages/admissions.php');
}

try {
    db_query(
        'INSERT INTO enquiries (student_name, date_of_birth, gender, current_school, intended_form, intended_year, parent_name, parent_email, parent_phone, message, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $studentName,
            $dob !== '' && strtotime($dob) ? date('Y-m-d', strtotime($dob)) : null,
            $gender,
            $currentSchool ?: null,
            in_array($intendedForm, [1, 2, 3, 4], true) ? $intendedForm : null,
            $intendedYear >= (int) date('Y') && $intendedYear <= (int) date('Y') + 1 ? $intendedYear : null,
            $parentName, $email, $phone ?: null, $message,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]
    );
    $enquiryId = (int) db()->lastInsertId();
    wf_record_intake('enquiry', $enquiryId);
    notify_admins('New admissions enquiry', "$studentName (Form " . ($intendedForm ?: '?') . ") — from {$parentName} <{$email}>.\nOpen the admin panel: Admissions Enquiries.");
    flash_set('success', 'Thank you — your admissions enquiry has been received. The admissions office will respond by email.');
} catch (Throwable $e) {
    khs_log('database', 'Enquiry insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong submitting your enquiry. Please try again shortly.');
}

redirect('/pages/admissions.php');
