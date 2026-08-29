<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$alumniId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($alumniId < 1) {
    redirect('/admin/alumni/list.php');
}

$pageTitle = 'Alumni Password';
$activeSidebar = 'alumni';
$errors = [];
$back = '/admin/alumni/list.php';

try {
    $alumnus = db_query('SELECT a.id, a.full_name, a.email, a.status, a.user_id, u.username FROM alumni a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = ?', [$alumniId])->fetch();
} catch (Throwable $e) {
    khs_log('app', 'Alumni password page load failed: ' . $e->getMessage());
    $alumnus = null;
}

if (!$alumnus) {
    flash_set('error', 'Application not found.');
    redirect($back);
}
if ($alumnus['status'] !== 'approved' || !$alumnus['user_id']) {
    flash_set('error', 'This alumnus has no login account yet. Approve the application first.');
    redirect($back);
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
                [password_hash($password, PASSWORD_DEFAULT), $alumnus['user_id']]
            );
            audit('update', 'users', (int) $alumnus['user_id'], 'Password changed for alumnus ' . $alumnus['full_name']);

            $loginUrl = url('/admin/login.php');
            $mailed = khs_mail(
                $alumnus['email'],
                'Your ' . setting('school_name') . ' alumni account password',
                "Dear {$alumnus['full_name']},\n\nYour alumni password has been reset.\n\n  Username: {$alumnus['username']}\n  Password: {$password}\n\nSign in here: {$loginUrl}\n\nPlease change it after signing in.\n\n— " . setting('school_name')
            );
            if (!$mailed) {
                khs_log('app', 'Alumni password email could not be delivered', ['alumnus' => $alumnus['email']]);
            }

            flash_set('success', "Password changed for {$alumnus['full_name']} (username: {$alumnus['username']}). New password: {$password}" . ($mailed ? " — emailed to {$alumnus['email']}." : ' — WARNING: email failed, share the password manually.'));
            redirect($back);
        } catch (Throwable $e) {
            khs_log('database', 'Alumni password update failed: ' . $e->getMessage());
            $errors[] = 'Could not change the password. The error has been logged.';
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Change Password — <?= e($alumnus['full_name']) ?></h3><a href="<?= url($back) ?>" class="card-link">&larr; Back to applications</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <p class="form-note">Username: <strong><?= e($alumnus['username']) ?></strong> &middot; Login email: <?= e($alumnus['email']) ?>. The new password is emailed to the alumnus and also shown below — share it manually if email fails. This clears any lockout on the account.</p>
  <form method="post" style="max-width:480px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $alumniId ?>">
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