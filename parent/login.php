<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';

$pageTitle = 'Parent Portal Sign In';
$pageDescription = 'Sign in to the Kangema High School parent calendar.';
$activeNav = 'parents';
$error = '';

if (parent_logged_in()) {
    redirect('/parent/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = mb_strtolower(clean($_POST['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter the email address registered with the school.';
    } else {
        $account = parent_account_by_email($email);
        if (!$account || empty($account['is_active'])) {
            // Same wording whether or not the address exists, to avoid confirming accounts.
            $error = 'If that email belongs to an activated parent account, a sign-in code has been sent. You can also <a href="' . e(url('/parent/activate.php')) . '">activate an account</a>.';
        } else {
            parent_pending_start([
                'mode' => 'login',
                'email' => $email,
                'name' => $account['full_name'],
                'parent_id' => (int) $account['id'],
            ]);
            $sent = parent_deliver_otp();
            if ($sent['ok']) {
                flash_set('success', 'We sent a 6-digit sign-in code to ' . parent_mask_email($email) . '.');
                redirect('/parent/verify.php');
            }
            $error = $sent['error'];
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <p class="breadcrumb"><a href="<?= url('/index.php') ?>">Home</a> / Parent Portal</p>
    <h1>Parent Portal</h1>
    <p>Activities for your own children, including notices not shown publicly.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:640px;">
    <?php if ($error !== ''): ?><div class="alert show alert-error" role="status"><?= $error ?></div><?php endif; ?>
    <div class="panel">
      <h3>Sign in with a one-time code</h3>
      <p class="form-note">Enter the email address the school holds for you. We will send a 6-digit code — there is no password to remember.</p>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="p-email">Guardian email address</label>
          <input id="p-email" name="email" type="email" maxlength="150" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Email me a sign-in code</button>
      </form>
      <p class="form-note" style="margin-top:16px;">First time here? <a href="<?= url('/parent/activate.php') ?>">Activate your account</a> with your child's admission number.</p>
    </div>
    <p class="form-note">The public <a href="<?= url('/pages/calendar.php') ?>">school calendar</a> is available without signing in.</p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
