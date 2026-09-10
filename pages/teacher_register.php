<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Teacher Registration';
$pageDescription = 'Create a teacher account at ' . setting('school_name') . ' to upload assignments for students.';
$activeNav = '';

$errors = [];
$values = ['full_name' => '', 'email' => '', 'phone' => '', 'username' => '', 'subject' => ''];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $_) { $values[$k] = clean($_POST[$k] ?? ''); }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($values['full_name'] === '' || !preg_match('/^[a-zA-Z][a-zA-Z\s.\'-]{2,100}$/', $values['full_name'])) {
        $errors[] = 'Please enter your full name (letters only, at least 3 characters).';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($values['phone'] !== '' && !preg_match('/^[0-9+\s-]{8,20}$/', $values['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $values['username'])) {
        $errors[] = 'Username must be 3–60 characters — letters, numbers, dots, dashes or underscores only.';
    }
    if ($values['subject'] === '' || mb_strlen($values['subject']) > 100) {
        $errors[] = 'Please tell us the subject(s) you teach.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $dupe = db_query('SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1', [$values['username'], $values['email']])->fetch();
            if ($dupe) {
                $errors[] = strcasecmp($dupe['username'], $values['username']) === 0
                    ? 'That username is already taken.'
                    : 'That email address is already in use.';
            }
        } catch (Throwable $e) {
            khs_log('database', 'Teacher registration duplicate check failed: ' . $e->getMessage());
            $errors[] = 'Could not verify uniqueness. The error has been logged.';
        }

        if (!$errors) {
            try {
                $role = db_query("SELECT id, name FROM roles WHERE name = 'teacher' LIMIT 1")->fetch();
                if (!$role) {
                    throw new RuntimeException('Teacher role is not configured.');
                }
                db_query(
                    'INSERT INTO users (role_id, full_name, username, email, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 0)',
                    [(int) $role['id'], $values['full_name'], $values['username'], $values['email'], password_hash($password, PASSWORD_DEFAULT)]
                );
                $newId = (int) db()->lastInsertId();
                audit('create', 'users', $newId, 'Teacher registration: ' . $values['full_name'] . ' (' . $values['username'] . ')');
                notify_admins(
                    'New teacher registration awaiting approval',
                    "{$values['full_name']} ({$values['email']}) has registered to upload assignments. Approve the account under Admin > Teacher Accounts.",
                    'general',
                    '/admin/teacher/list.php',
                    'academic_manager'
                );
                $done = true;
            } catch (Throwable $e) {
                khs_log('database', 'Teacher registration insert failed: ' . $e->getMessage());
                $errors[] = 'Could not create the account. The error has been logged.';
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Teacher Registration</p>
    <h1>Teacher Portal</h1>
    <p>Register a teacher account to upload assignments and exam papers for students. Existing staff can sign in instead.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card-grid cols-2" style="align-items:flex-start;">
      <div>
        <?php if ($done): ?>
          <div class="panel">
            <span class="eyebrow">Almost there</span>
            <h2 style="font-size:1.4rem;">Application received</h2>
            <p>Your registration has been submitted. The school administration will review it and activate your account before you can sign in.</p>
            <p class="form-note">You will be able to log in at the <a href="<?= url('/admin/login.php') ?>" class="card-link">staff sign-in page</a> once your account is approved.</p>
          </div>
        <?php else: ?>
          <form class="form-panel" method="post" action="<?= url('/pages/teacher_register.php') ?>">
            <?= csrf_field() ?>
            <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
            <div class="form-row">
              <div class="form-group"><label for="t-name">Full Name</label><input id="t-name" name="full_name" type="text" maxlength="100" required value="<?= e($values['full_name']) ?>"></div>
              <div class="form-group"><label for="t-username">Username</label><input id="t-username" name="username" type="text" maxlength="60" required value="<?= e($values['username']) ?>" placeholder="e.g. j.mwangi"></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="t-email">Email Address</label><input id="t-email" name="email" type="email" maxlength="150" required value="<?= e($values['email']) ?>"></div>
              <div class="form-group"><label for="t-phone">Phone (optional)</label><input id="t-phone" name="phone" type="tel" maxlength="20" value="<?= e($values['phone']) ?>"></div>
            </div>
            <div class="form-group"><label for="t-subject">Subject(s) You Teach</label><input id="t-subject" name="subject" type="text" maxlength="100" required value="<?= e($values['subject']) ?>" placeholder="e.g. Mathematics, Biology"></div>
            <div class="form-row">
              <div class="form-group">
                <label for="t-pass">Password</label>
                <div class="password-wrap">
                  <input id="t-pass" name="password" type="password" required minlength="8">
                  <button type="button" class="password-toggle" data-toggle-password="t-pass" aria-pressed="false">Show</button>
                </div>
              </div>
              <div class="form-group">
                <label for="t-pass2">Confirm Password</label>
                <div class="password-wrap">
                  <input id="t-pass2" name="password_confirm" type="password" required minlength="8">
                  <button type="button" class="password-toggle" data-toggle-password="t-pass2" aria-pressed="false">Show</button>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register Teacher Account</button>
            <p class="form-note">Your account is activated by the school administration before you can sign in. Protected by CSRF verification.</p>
          </form>
        <?php endif; ?>
      </div>
      <div>
        <span class="eyebrow">How it works</span>
        <h2>Steps to start uploading</h2>
        <div class="route-step"><div class="route-num">1</div><div><h4>Register below</h4><p>Fill in your details and choose a username and password.</p></div></div>
        <div class="route-step"><div class="route-num">2</div><div><h4>Wait for approval</h4><p>The administration verifies you are a member of staff and activates the account.</p></div></div>
        <div class="route-step"><div class="route-num">3</div><div><h4>Sign in &amp; upload</h4><p>Log in at the staff sign-in page and upload assignments from your teacher dashboard.</p></div></div>
        <div class="panel" style="margin-top:20px;">
          <h3 style="font-size:1rem;margin-bottom:8px;">Already registered?</h3>
          <p style="margin:0;"><a href="<?= url('/admin/login.php') ?>" class="card-link">Sign in here &rarr;</a></p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>