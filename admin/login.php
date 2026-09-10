<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect('/admin/index.php');
}

$error = '';
$showOtp = false; // becomes true when the account is locked and needs an unlock code.
$otpSent = false; // true right after a lock is first triggered.

function login_otp_resend_locked(string $username): bool {
    if ($username === '') return false;
    try {
        $u = db_query('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1', [$username])->fetch();
        if (!$u) return false;
        $stillLocked = !empty($u['locked_until']) && strtotime($u['locked_until']) > time();
        if (!$stillLocked) return false;
        $otp = issue_login_otp((int) $u['id']);
        if ($otp !== null) {
            send_unlock_otp_email((string) $u['email'], (string) $u['full_name'], $otp, $u['username']);
        }
        return true;
    } catch (Throwable $e) {
        khs_log('database', 'OTP resend lookup failed: ' . $e->getMessage());
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = clean($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $otp = trim((string) ($_POST['otp'] ?? ''));

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $result = attempt_login($username, $password, $otp !== '' ? $otp : null);
        if ($result === 'ok') {
            if (has_role(['alumni'])) {
                redirect('/admin/alumni/my_story.php');
            }
            if (has_role(['teacher'])) {
                redirect('/admin/teacher/index.php');
            }
            redirect('/admin/index.php');
        }
        $messages = [
            'no_user'           => 'We could not find an account with that username. Please check the spelling and try again.',
            'bad_password'      => 'The password you entered is incorrect. Please try again.',
            'locked'            => 'This account is locked after repeated failed attempts. Enter the unlock code we emailed you, then enter your password.',
            'locked_otp_sent'   => 'Too many failed attempts. This account is now locked and we have emailed a 6-digit unlock code to the account holder. Enter the code and your password below.',
            'bad_otp'           => 'That unlock code is invalid or has expired. Check your email and try again.',
            'attack'            => 'Your input was blocked for security reasons. Please leave only the credentials form and try normally — or contact the school administration.',
            'error'             => 'Could not complete the sign-in. The error has been logged for review.',
        ];
        $error = $messages[$result] ?? 'Sign-in failed. Please try again.';
        // When locked (or just locked), present the unlock OTP field.
        $showOtp = in_array($result, ['locked', 'locked_otp_sent', 'bad_otp'], true);
        $otpSent = $result === 'locked_otp_sent';
    }
}

// Resend-OTP action (GET so the browser can land here without a CSRF token).
if (($_GET['action'] ?? '') === 'resend-otp') {
    $u = trim($_GET['username'] ?? '');
    if ($u !== '' && login_otp_resend_locked($u)) {
        $error = 'A new unlock code was emailed to the account holder.';
        $showOtp = true;
    } else {
        $error = 'We could not resend a code for that username.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login | Kangema High School</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,600;0,700;1,500&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" sizes="64x64" href="<?= e(upload_url('favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(upload_url('apple-touch-icon.png')) ?>">
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body class="admin-body">
<div class="admin-login-page">
  <div class="admin-login-card">
    <a href="<?= url('/index.php') ?>" class="brand" style="justify-content:center;">
      <img src="<?= e(upload_url('uploads/logo-mark.png')) ?>" alt="KHS crest" class="brand-logo" style="width:64px;height:64px;">
    </a>
    <p class="sub" style="text-align:center;margin-top:8px;">Authorised staff only. All access is logged for security.</p>
    <?php if ($error): ?>
      <div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= url('/admin/login.php') ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="username">Username or Email</label>
        <input id="username" name="username" type="text" required autocomplete="username" value="<?= e($_POST['username'] ?? ($_GET['username'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input id="password" name="password" type="password" required autocomplete="current-password">
          <button type="button" class="password-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
        </div>
      </div>
      <?php if ($showOtp): ?>
        <div class="form-group">
          <label for="otp">Unlock code (from your email)</label>
          <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="6-digit code" required value="<?= e($_POST['otp'] ?? '') ?>">
          <p class="form-note" style="margin-top:6px;">Enter the 6-digit code emailed to you, then your password. <?= $otpSent ? 'A new code has just been sent.' : '' ?></p>
        </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary btn-block"><?= $showOtp ? 'Unlock &amp; Sign In' : 'Sign In' ?></button>
    </form>
    <?php if ($showOtp): ?>
      <p class="form-note" style="text-align:center;margin-top:12px;">Didn't get a code?
        <a href="<?= url('/admin/login.php?action=resend-otp&username=') . urlencode($_POST['username'] ?? ($_GET['username'] ?? '')) ?>" class="card-link">Resend code</a>
      </p>
    <?php endif; ?>
    <p class="divider-note">Protected by session security, CSRF tokens and login-attempt throttling (account locks after 5 failures and emails an unlock code).</p>
  </div>
</div>
<script src="<?= url('/assets/js/main.js') ?>"></script>
</body>
</html>
