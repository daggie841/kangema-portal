<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pageTitle = 'Edit User';
$activeSidebar = 'users';
$errors = [];
$account = null;

try {
    // NOTE: deliberately NOT named $user — admin_header.php overwrites
    // $user with the logged-in session array.
    $account = db_query(
        'SELECT u.id, u.role_id, u.full_name, u.username, u.email, u.is_active, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
        [$id]
    )->fetch();
    $roles = db_query("SELECT id, name FROM roles WHERE name <> 'super_admin' ORDER BY name")->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'User edit load failed: ' . $e->getMessage());
    $roles = [];
}

// Super Admin accounts are untouchable through the panel.
if ($account && $account['role'] === 'super_admin') {
    flash_set('error', 'Super Admin accounts are protected and cannot be edited here.');
    redirect('/admin/users/list.php');
}
if (!$account) {
    flash_set('error', 'User not found.');
    redirect('/admin/users/list.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = clean($_POST['full_name'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $username)) {
        $errors[] = 'Username must be 3–60 characters — letters, numbers, dots, dashes or underscores only.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (!$roleId) {
        $errors[] = 'Please choose a role.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters (or leave both password fields blank to keep the current one).';
    } elseif ($password !== '' && $password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    } else {
        try {
            $dupe = db_query('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1', [$username, $email, $id])->fetch();
            if ($dupe) {
                $errors[] = 'That username or email is already used by another account.';
            }
        } catch (Throwable $e) {
            khs_log('database', 'User edit duplicate check failed: ' . $e->getMessage());
            $errors[] = 'Could not verify uniqueness.';
        }

        if (!$errors) {
            try {
                db_query(
                    'UPDATE users SET full_name = ?, username = ?, email = ?, role_id = ?, is_active = ? WHERE id = ?',
                    [$fullName, $username, $email, $roleId, $isActive, $id]
                );
                if ($password !== '') {
                    db_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                audit('update', 'users', $id, $fullName . ' (' . $username . ')' . ($password !== '' ? ' — password changed' : ''));
                flash_set('success', "Account for {$fullName} updated.");
                redirect('/admin/users/list.php');
            } catch (Throwable $e) {
                khs_log('database', 'User update failed: ' . $e->getMessage());
                $errors[] = 'Could not save the account. The error has been logged.';
            }
        }
    }
    // Keep whatever the user typed so the form re-fills after an error.
    $account = array_merge($account, [
        'full_name' => $fullName,
        'username' => $username,
        'email' => $email,
        'role_id' => $roleId ?: $account['role_id'],
        'is_active' => $isActive,
    ]);
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Edit Account — <?= e($account['full_name'] ?? '') ?></h3><a href="<?= url('/admin/users/list.php') ?>" class="card-link">&larr; Back to users</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" style="max-width:640px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-row">
      <div class="form-group"><label for="u-name">Full Name</label><input id="u-name" name="full_name" type="text" maxlength="80" required value="<?= e($account['full_name'] ?? '') ?>"></div>
      <div class="form-group"><label for="u-username">Username</label><input id="u-username" name="username" type="text" maxlength="30" required value="<?= e($account['username'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="u-email">Email Address</label><input id="u-email" name="email" type="email" required value="<?= e($account['email'] ?? '') ?>"></div>
      <div class="form-group">
        <label for="u-role">Role</label>
        <select id="u-role" name="role_id" required>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= ($account['role_id'] ?? 0) == $r['id'] ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $r['name']))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="u-pass">New Password</label>
        <div class="password-wrap">
          <input id="u-pass" name="password" type="password" minlength="8" placeholder="Leave blank to keep current">
          <button type="button" class="password-toggle" data-toggle-password="u-pass" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="form-group">
        <label for="u-pass2">Confirm New Password</label>
        <div class="password-wrap">
          <input id="u-pass2" name="password_confirm" type="password" minlength="8">
          <button type="button" class="password-toggle" data-toggle-password="u-pass2" aria-pressed="false">Show</button>
        </div>
      </div>
    </div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px;">
      <input id="u-active" name="is_active" type="checkbox" value="1" <?= !empty($account['is_active']) ? 'checked' : '' ?>>
      <label for="u-active" style="margin:0;">Account is active (can log in)</label>
    </div>
    <button type="submit" class="btn btn-primary">Save Changes</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
