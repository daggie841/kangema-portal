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
$enquiryType = ($_POST['enquiry_type'] ?? '') === 'transfer' ? 'transfer' : 'new_joiner';
$intendedForm = (int) ($_POST['intended_form'] ?? 0);
$intendedTerm = (int) ($_POST['intended_term'] ?? 0);
$intendedYear = (int) ($_POST['intended_year'] ?? 0);
$parentName = clean($_POST['parent_name'] ?? '');
$email = filter_var(trim($_POST['parent_email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone = clean($_POST['parent_phone'] ?? '');
$message = clean($_POST['message'] ?? '');

if ($studentName === '' || $parentName === '' || !$email || $message === '') {
    flash_set('error', 'Please fill in the student name, parent/guardian name, a valid email and your questions.');
    redirect('/pages/admissions.php');
}
if (!in_array($intendedTerm, [1, 2, 3], true)) {
    flash_set('error', 'Please select the term you are applying for (e.g. Term 2 2026).');
    redirect('/pages/admissions.php');
}

// Transfers must attach their most recent result slip or report card.
$resultSlipPath = null;
if (isset($_FILES['result_slip']) && $_FILES['result_slip']['error'] !== UPLOAD_ERR_NO_FILE) {
    if (!empty($_FILES['result_slip']['name'])) {
        $resultSlipPath = handle_upload('result_slip', 'admissions', array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOCUMENT_TYPES));
        if (!$resultSlipPath) {
            khs_log('security', 'Admissions result slip rejected', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'name' => $_FILES['result_slip']['name'] ?? '']);
            flash_set('error', 'The result slip could not be accepted — please attach a JPG, PNG or PDF under 5 MB.');
            redirect('/pages/admissions.php');
        }
    }
}
if ($enquiryType === 'transfer' && !$resultSlipPath) {
    flash_set('error', 'Transfer applications require the student’s last result slip or report card to be attached.');
    redirect('/pages/admissions.php');
}

try {
    db_query(
        'INSERT INTO enquiries (student_name, date_of_birth, gender, current_school, intended_form, intended_term, intended_year, enquiry_type, result_slip_path, parent_name, parent_email, parent_phone, message, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $studentName,
            $dob !== '' && strtotime($dob) ? date('Y-m-d', strtotime($dob)) : null,
            $gender,
            $currentSchool ?: null,
            in_array($intendedForm, [1, 2, 3, 4], true) ? $intendedForm : null,
            $intendedTerm,
            $intendedYear >= (int) date('Y') && $intendedYear <= (int) date('Y') + 1 ? $intendedYear : null,
            $enquiryType,
            $resultSlipPath,
            $parentName, $email, $phone ?: null, $message,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]
    );
    $enquiryId = (int) db()->lastInsertId();
    wf_record_intake('enquiry', $enquiryId);
    $typeLabel = $enquiryType === 'transfer' ? 'Transfer' : 'New Joiner';
    notify_admins_bell(
        'New admissions enquiry (' . $typeLabel . ')',
        "$studentName — $typeLabel, Term $intendedTerm " . ($intendedYear ?: date('Y')) . ", Form " . ($intendedForm ?: '?') . " — from {$parentName} <{$email}>.",
        'enquiry',
        '/admin/enquiries/view.php?id=' . $enquiryId
    );
    send_enquiry_email(
        $studentName,
        $dob !== '' && strtotime($dob) ? date('Y-m-d', strtotime($dob)) : null,
        $gender,
        $currentSchool ?: null,
        $typeLabel,
        in_array($intendedForm, [1, 2, 3, 4], true) ? $intendedForm : null,
        $intendedTerm,
        $intendedYear >= (int) date('Y') && $intendedYear <= (int) date('Y') + 1 ? $intendedYear : null,
        $parentName,
        $email,
        $phone ?: '',
        $message,
        $enquiryId
    );
    send_enquiry_acknowledgement_email($parentName, $email);
    $flashMsg = $resultSlipPath
        ? 'Thank you — your admissions enquiry (with result slip) has been received. The admissions office will respond by email.'
        : 'Thank you — your admissions enquiry has been received. The admissions office will respond by email.';
    flash_set('success', $flashMsg);
} catch (Throwable $e) {
    khs_log('database', 'Enquiry insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong submitting your enquiry. Please try again shortly.');
}

redirect('/pages/admissions.php');
