<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/alumni.php');
}
require_csrf();

$name = clean($_POST['full_name'] ?? '');
$year = (int) ($_POST['graduation_year'] ?? 0);
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$story = clean($_POST['story'] ?? '');

if ($name === '' || !$email || $year < 1960) {
    flash_set('error', 'Please fill in your name, a valid email and graduation year.');
    redirect('/pages/alumni.php#alumni-form');
}

try {
    db_query(
        'INSERT INTO alumni (full_name, graduation_year, email, story, is_public) VALUES (?, ?, ?, ?, 0)',
        [$name, $year, $email, $story ?: null]
    );
    flash_set('success', 'Thank you — you have been registered with our alumni network.');
} catch (Throwable $e) {
    khs_log('database', 'Alumni registration insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong saving your registration. Please try again shortly.');
}

redirect('/pages/alumni.php#alumni-form');
