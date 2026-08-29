<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id < 1) {
    redirect('/admin/users/list.php');
}

$pageTitle = 'Change Password';
$activeSidebar = 'users';
$errors = [];

try {
    $account = db_query('SELECT id, full_name, username FROM users WHERE id = ?', [$id])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Password page load failed: ' . $e->getMessage());
    $account = null;
}

if (!$account) {
    flash_set('error', 'User not found.');
    redirect('/admin/users/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    } else {
        try {
            db_query(
                'UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), $id]
            );
            audit('update', 'users', $id, 'Password changed by ' . (current_user()['username'] ?? 'unknown'));
            flash_set('success', "Password for {$account['full_name']} has been changed.");
            redirect('/admin/users/list.php');
        } catch (Throwable $e) {
            khs_log('database', 'Password update failed: ' . $e->getMessage());
            $errors[] = 'Could not change the password. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Change Password — <?= e($account['full_name']) ?></h3><a href="<?= url('/admin/users/list.php') ?>" class="card-link">&larr; Back to users</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <p class="form-note">Setting a new password immediately resets any failed-attempt lockout on this account. The person will log in with the new password.</p>
  <form method="post" style="max-width:480px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-row">
      <div class="form-group">
        <label for="p-pass">New Password</label>
        <div class="password-wrap">
          <input id="p-pass" name="password" type="password" minlength="8" required autocomplete="new-password">
          <button type="button" class="password-toggle" data-toggle-password="p-pass" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="form-group">
        <label for="p-pass2">Confirm New Password</label>
        <div class="password-wrap">
          <input id="p-pass2" name="password_confirm" type="password" minlength="8" required autocomplete="new-password">
          <button type="button" class="password-toggle" data-toggle-password="p-pass2" aria-pressed="false">Show</button>
        </div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Change Password</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>