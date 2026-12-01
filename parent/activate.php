<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';

if (parent_logged_in()) {
    redirect('/parent/index.php');
}

$pageTitle = 'Activate Parent Account';
$pageDescription = 'Activate access to the Kangema High School parent calendar.';
$activeNav = 'parents';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $admission = clean($_POST['admission_no'] ?? '');
    $contact = clean($_POST['contact'] ?? '');
    if ($admission === '' || $contact === '') {
        $errors[] = 'Enter the admission number and the guardian email or phone number registered with the school.';
    } else {
        $match = parent_find_guardian_match($admission, $contact);
        if (!$match) {
            $errors[] = 'Those details do not match our records. Check the admission number and use the phone number or email address the school holds for the parent or guardian.';
        } else {
            $guardian = $match['guardian'];
            $student = $match['student'];
            $email = trim((string) ($guardian['email'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'There is no email address on file for this guardian. Please contact the school office so a parent account can be activated.';
            } else {
                $existing = parent_account_by_email($email);
                $allIds = array_map(static fn($s) => (int) $s['id'], parent_students_by_guardian_email($email));
                if (!in_array((int) $student['id'], $allIds, true)) $allIds[] = (int) $student['id'];
                parent_pending_start([
                    'mode' => 'activate',
                    'email' => mb_strtolower($email),
                    'name' => $guardian['full_name'] ?: ($existing['full_name'] ?? 'Parent / Guardian'),
                    'phone' => $guardian['phone'] ?? '',
                    'student_id' => (int) $student['id'],
                    'student_ids' => $allIds,
                    'admission_no' => (string) $student['admission_no'],
                    'relationship' => (string) ($guardian['relationship'] ?? 'Parent'),
                    'parent_id' => (int) ($existing['id'] ?? 0),
                ]);
                $nKids = count($allIds);
            $sent = parent_deliver_otp();
                if ($sent['ok']) {
                    flash_set('success', 'We sent a 6-digit code to ' . parent_mask_email($email) . '. ' . ($nKids > 1 ? 'All ' . $nKids . ' children registered under this email will be added.' : 'Enter it on the next screen.'));
                    redirect('/parent/verify.php');
                }
                $errors[] = $sent['error'];
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / <a href="<?= url('/parent/login.php') ?>">Parent Portal</a> / Activate</p>
    <h1>Activate your parent account</h1>
    <p>Use your child's admission number and the guardian contact the school has on file.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:640px;">
    <?= khs_alerts($errors) ?>
    <div class="panel">
      <h3>Verify your details</h3>
      <p class="form-note">An admission number on its own cannot open an account. We check the guardian phone or email recorded by the school, then send a one-time code to the registered email address.</p>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="p-admission">Child's admission number</label>
          <input id="p-admission" name="admission_no" type="text" maxlength="40" value="<?= e($_POST['admission_no'] ?? '') ?>" required autocomplete="off">
        </div>
        <div class="form-group">
          <label for="p-contact">Guardian email or phone number</label>
          <input id="p-contact" name="contact" type="text" maxlength="150" value="<?= e($_POST['contact'] ?? '') ?>" required autocomplete="email">
          <p class="form-note">Use the contact the school already holds for you. It will not be shown back to you in full.</p>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send verification code</button>
      </form>
      <p class="form-note" style="margin-top:16px;">Already activated? <a href="<?= url('/parent/login.php') ?>">Sign in with a code</a>.</p>
    </div>
    <p class="form-note">If your contact details have changed, or your child's admission number is not recognised, please contact the school office. For privacy, the office must update guardian records for you.</p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
