<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$pageTitle = 'Add User';
$activeSidebar = 'users';
$errors = [];

try {
    // Super Admin is deliberately excluded: protected accounts are created
    // directly in the database so the panel can never mint a new one.
    $roles = db_query("SELECT id, name FROM roles WHERE name <> 'super_admin' ORDER BY name")->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'User add role lookup failed: ' . $e->getMessage());
    $roles = [];
}

$values = ['full_name' => '', 'username' => '', 'email' => '', 'role_id' => '', 'is_active' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $_) { $values[$k] = clean($_POST[$k] ?? ''); }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';
    $values['is_active'] = isset($_POST['is_active']) ? '1' : '0';

    if ($values['full_name'] === '') {
        $errors[] = 'Full name is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $values['username'])) {
        $errors[] = 'Username must be 3–60 characters — letters, numbers, dots, dashes or underscores only.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (!(int) $values['role_id']) {
        $errors[] = 'Please choose a role.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    } else {
        try {
            $dupe = db_query('SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1', [$values['username'], $values['email']])->fetch();
            if ($dupe) {
                $errors[] = strcasecmp($dupe['username'], $values['username']) === 0
                    ? 'That username is already taken.'
                    : 'That email address is already in use.';
            }
        } catch (Throwable $e) {
            khs_log('database', 'User duplicate check failed: ' . $e->getMessage());
            $errors[] = 'Could not verify uniqueness. The error has been logged.';
        }

        if (!$errors) {
            try {
                db_query(
                    'INSERT INTO users (role_id, full_name, username, email, password_hash, is_active)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [(int) $values['role_id'], $values['full_name'], $values['username'], $values['email'],
                     password_hash($password, PASSWORD_DEFAULT), (int) $values['is_active']]
                );
                $newId = (int) db()->lastInsertId();
                audit('create', 'users', $newId, $values['full_name'] . ' (' . $values['username'] . ')');
                flash_set('success', "Account for {$values['full_name']} created.");
                redirect('/admin/users/list.php');
            } catch (Throwable $e) {
                khs_log('database', 'User insert failed: ' . $e->getMessage());
                $errors[] = str_contains(strtolower($e->getMessage()), 'duplicate')
                    ? 'That username or email is already taken.'
                    : 'Could not create the account. The error has been logged.';
            }
        }
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Create a Staff Account</h3><a href="<?= url('/admin/users/list.php') ?>" class="card-link">&larr; Back to users</a></div>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" style="max-width:640px;">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label for="u-name">Full Name</label><input id="u-name" name="full_name" type="text" maxlength="80" required value="<?= e($values['full_name']) ?>"></div>
      <div class="form-group"><label for="u-username">Username</label><input id="u-username" name="username" type="text" maxlength="30" required value="<?= e($values['username']) ?>" placeholder="e.g. j.mwangi"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="u-email">Email Address</label><input id="u-email" name="email" type="email" required value="<?= e($values['email']) ?>"></div>
      <div class="form-group">
        <label for="u-role">Role</label>
        <select id="u-role" name="role_id" required>
          <option value="">— Select role —</option>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= $values['role_id'] == $r['id'] ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $r['name']))) ?></option>
          <?php endforeach; ?>
        </select>
        <small class="form-note">Super Admin accounts are protected.</small>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="u-pass">Password</label>
        <div class="password-wrap">
          <input id="u-pass" name="password" type="password" required minlength="8">
          <button type="button" class="password-toggle" data-toggle-password="u-pass" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="form-group">
        <label for="u-pass2">Confirm Password</label>
        <div class="password-wrap">
          <input id="u-pass2" name="password_confirm" type="password" required minlength="8">
          <button type="button" class="password-toggle" data-toggle-password="u-pass2" aria-pressed="false">Show</button>
        </div>
      </div>
    </div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px;">
      <input id="u-active" name="is_active" type="checkbox" value="1" <?= $values['is_active'] === '1' ? 'checked' : '' ?>>
      <label for="u-active" style="margin:0;">Account is active (can log in)</label>
    </div>
    <button type="submit" class="btn btn-primary">Create Account</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
