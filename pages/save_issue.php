<?php
require_once __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/report_issue.php');
}
require_csrf();

// Honeypot spam trap
if (!empty($_POST['website'])) {
    khs_log('security', 'Maintenance report honeypot triggered', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    redirect('/pages/report_issue.php');
}

$title = clean($_POST['title'] ?? '');
$description = clean($_POST['description'] ?? '');
$priority = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : 'medium';
$facilityId = (int) ($_POST['facility_id'] ?? 0) ?: null;
$location = clean($_POST['location_text'] ?? '') ?: null;
$name = clean($_POST['reporter_name'] ?? '') ?: null;
$phone = clean($_POST['reporter_phone'] ?? '') ?: null;

if ($title === '' || $description === '') {
    flash_set('error', 'Please describe what is wrong and where.');
    redirect('/pages/report_issue.php');
}

// Optional photo — validated by MIME type, size-limited, randomised name.
$photoPath = handle_upload('photo', 'maintenance', ALLOWED_IMAGE_TYPES);
if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE && !$photoPath) {
    flash_set('error', 'The photo could not be accepted (JPEG/PNG/WebP only, max 5 MB). The report was not saved — please try again.');
    redirect('/pages/report_issue.php');
}

try {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $ref = make_reference_code('MR');
        try {
            db_query(
                'INSERT INTO maintenance_reports (reference_code, source, reporter_name, reporter_phone, facility_id, location_text, title, description, photo_path, priority, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$ref, 'public', $name, $phone, $facilityId, $location, $title, $description,
                 $photoPath, $priority, $_SERVER['REMOTE_ADDR'] ?? null]
            );
            break;
        } catch (RuntimeException $e) {
            if ($attempt === 4) throw $e;
        }
    }
    wf_record_intake('maintenance', (int) db()->lastInsertId());
    notify_admins_bell(
        "New maintenance report ($priority)",
        "$title — ref $ref\n" . ($location ?? $facilityId ? "Location: " . ($location ?? ('facility #' . $facilityId)) : 'Location not given'),
        'maintenance',
        '/admin/maintenance/list.php'
    );
    send_issue_email($title, $ref, $priority, $location, $facilityId, $name, $phone, $description);
    flash_set('success', "Thank you — your report has been received with reference {$ref}. The operations office will take it from here.");
} catch (Throwable $e) {
    khs_log('database', 'Maintenance report insert failed: ' . $e->getMessage());
    flash_set('error', 'Something went wrong submitting the report. Please try again shortly.');
}

redirect('/pages/report_issue.php');
