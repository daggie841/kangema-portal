<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$pageTitle = 'Change My Password';
$activeSidebar = 'myPassword';
$errors = [];
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $current = (string) ($_POST['current_password'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    try {
        $row = db_query('SELECT password_hash FROM users WHERE id = ?', [$me['id']])->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Password confirmation does not match.';
        }
    } catch (Throwable $e) {
        khs_log('database', 'Password change lookup failed: ' . $e->getMessage());
        $errors[] = 'Could not verify your current password.';
    }

    if (!$errors) {
        try {
            db_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $me['id']]);
            audit('update', 'users', $me['id'], 'Password changed by self');
            flash_set('success', 'Your password has been changed.');
            redirect('/admin/index.php');
        } catch (Throwable $e) {
            khs_log('database', 'Password change failed: ' . $e->getMessage());
            $errors[] = 'Could not change your password. The error has been logged.';
        }
    }
}

require __DIR__ . '/../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Change My Password</h3></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:480px;">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="pw-current">Current Password</label>
      <div class="password-wrap">
        <input id="pw-current" name="current_password" type="password" required autocomplete="current-password">
        <button type="button" class="password-toggle" data-toggle-password="pw-current" aria-pressed="false">Show</button>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="pw-new">New Password</label>
        <div class="password-wrap">
          <input id="pw-new" name="password" type="password" minlength="8" required autocomplete="new-password">
          <button type="button" class="password-toggle" data-toggle-password="pw-new" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="form-group">
        <label for="pw-new2">Confirm New Password</label>
        <div class="password-wrap">
          <input id="pw-new2" name="password_confirm" type="password" minlength="8" required autocomplete="new-password">
          <button type="button" class="password-toggle" data-toggle-password="pw-new2" aria-pressed="false">Show</button>
        </div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Update Password</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>