<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect('/admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = clean($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $result = attempt_login($username, $password);
        if ($result === 'ok') {
            redirect(has_role(['alumni']) ? '/admin/alumni/my_story.php' : '/admin/index.php');
        }
        $messages = [
            'no_user'       => 'We could not find an account with that username. Please check the spelling and try again.',
            'bad_password'  => 'The password you entered is incorrect. Please try again.',
            'locked'        => 'This account is temporarily locked after repeated failed attempts. Please try again later.',
            'error'         => 'Could not complete the sign-in. The error has been logged for review.',
        ];
        $error = $messages[$result] ?? 'Sign-in failed. Please try again.';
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
    <a href="<?= url('/index.php') ?>" class="brand">
      <img src="<?= e(upload_url('logo-mark.png')) ?>" alt="KHS crest" class="brand-logo">
      <span class="brand-text">
        <span class="brand-name">Kangema High School</span>
        <span class="brand-tagline">Admin Dashboard</span>
      </span>
    </a>
    <h1>Sign in to the dashboard</h1>
    <p class="sub">Authorised staff only. All access is logged for security.</p>
    <?php if ($error): ?>
      <div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= url('/admin/login.php') ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="username">Username or Email</label>
        <input id="username" name="username" type="text" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input id="password" name="password" type="password" required autocomplete="current-password">
          <button type="button" class="password-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>
    <p class="divider-note">Protected by session security, CSRF tokens and login-attempt throttling.</p>
  </div>
</div>
<script src="<?= url('/assets/js/main.js') ?>"></script>
</body>
</html>
