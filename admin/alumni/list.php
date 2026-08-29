<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin', 'content_manager', 'editor']);

$pageTitle = 'Alumni Applications';
$activeSidebar = 'alumni';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $app = db_query('SELECT * FROM alumni WHERE id = ?', [$id])->fetch();
        if (!$app) {
            throw new RuntimeException('Application not found');
        }

        if ($action === 'approve') {
            if ($app['status'] === 'approved' && $app['user_id']) {
                flash_set('error', 'This applicant already has an account.');
                redirect('/admin/alumni/list.php');
            }
            $role = db_query("SELECT id FROM roles WHERE name = 'alumni' LIMIT 1")->fetch();
            if (!$role) {
                throw new RuntimeException('alumni role missing');
            }

            // Build a unique username from the applicant's email local part.
            $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9._-]/', '_', strstr($app['email'], '@', true) ?: 'alumnus'), '_'));
            $username = $base;
            $i = 1;
            while (db_query('SELECT id FROM users WHERE username = ?', [$username])->fetch()) {
                $username = $base . '_' . $i++;
            }

            $tempPassword = bin2hex(random_bytes(5));
            $hash = password_hash($tempPassword, PASSWORD_DEFAULT);

            $userId = null;
            $dupeUser = db_query('SELECT id FROM users WHERE email = ?', [$app['email']])->fetch();
            if ($dupeUser) {
                flash_set('error', 'A login already exists with the email ' . e($app['email']) . '. Link that account or change the alumnus email first.');
                redirect('/admin/alumni/list.php');
            }

            db_query(
                'INSERT INTO users (role_id, full_name, username, email, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 1)',
                [$role['id'], $app['full_name'], $username, $app['email'], $hash]
            );
            $userId = (int) db()->lastInsertId();
            db_query('UPDATE alumni SET status = ?, user_id = ? WHERE id = ?', ['approved', $userId, $id]);

            audit('approve', 'alumni', $id, 'Account created (' . $username . ') for ' . $app['full_name']);

            $loginUrl = url('/admin/login.php');
            $body = "Dear {$app['full_name']},\n\n"
                  . "Your alumni account at " . setting('school_name') . " has been approved.\n\n"
                  . "Login details:\n  Username: {$username}\n  Password: {$tempPassword}\n"
                  . "Sign in here: {$loginUrl}\n\n"
                  . "After signing in, open 'My Story' to write your alumni story. "
                  . "Once you submit it, the school will review and publish it. "
                  . "Please change your password the first time you sign in.\n\n"
                  . "Karibu tena!\n— " . setting('school_name');
            $mailed = khs_mail($app['email'], 'Your ' . setting('school_name') . ' alumni account', $body);
            if (!$mailed) {
                khs_log('app', 'Alumni approval email could not be delivered', ['alumnus' => $app['email'], 'username' => $username]);
            }
            flash_set('success', "Approved. Login: {$username} / password: {$tempPassword}" . ($mailed ? ' — emailed to ' . e($app['email']) : ' — WARNING: email failed to send, share the password manually.'));
        } elseif ($action === 'reject') {
            if ($app['status'] === 'approved') {
                flash_set('error', 'This application is already approved. Deactivate the login instead.');
                redirect('/admin/alumni/list.php');
            }
            db_query('UPDATE alumni SET status = ? WHERE id = ?', ['rejected', $id]);
            audit('reject', 'alumni', $id, 'Application rejected for ' . $app['full_name']);
            flash_set('success', 'Application rejected.');
        }
    } catch (Throwable $e) {
        khs_log('app', 'Alumni application action failed: ' . $e->getMessage());
        flash_set('error', 'Action failed. The error has been logged.');
    }
    redirect('/admin/alumni/list.php');
}

try {
    $apps = db_query('SELECT * FROM alumni ORDER BY FIELD(status, "pending", "approved", "rejected"), id DESC')->fetchAll();
} catch (Throwable $e) {
    khs_log('app', 'Alumni applications list query failed: ' . $e->getMessage());
    $apps = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head">
    <h3>Alumni Applications (<?= count($apps) ?>)</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= url('/admin/alumni/stories.php') ?>" class="btn btn-ghost btn-sm">Alumni Stories</a>
    </div>
  </div>
  <p class="form-note">Approve an application to automatically create a login for the alumnus (credentials are emailed to them). Rejected or pending applicants cannot sign in.</p>
  <?php if ($apps): ?>
  <div class="table-wrap" style="border:none;">
    <table class="data-table responsive-cards">
      <thead><tr><th>Name</th><th>Class / Stream</th><th>Email</th><th>Status</th><th>Applied</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($apps as $a):
        $badge = match ($a['status']) {
            'approved' => 'badge-success',
            'rejected' => 'badge-danger',
            default => 'badge-warning',
        };
      ?>
        <tr>
          <td data-label="Name"><?= e($a['full_name']) ?><br><small class="form-note" style="font-size:.8rem;">Adm No. <?= e($a['admission_no'] ?: '—') ?> &middot; Class of <?= e($a['graduation_year'] ?: '—') ?></small></td>
          <td data-label="Class / Stream"><?= e($a['class_stream'] ?: '—') ?></td>
          <td data-label="Email"><?= e($a['email']) ?></td>
          <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($a['status']) ?></span></td>
          <td data-label="Applied"><?= e(format_date($a['created_at'], 'd M Y')) ?></td>
          <td>
            <?php if ($a['status'] === 'pending'): ?>
              <div style="display:flex;gap:8px;">
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                  <input type="hidden" name="action" value="approve">
                  <button type="submit" class="btn btn-primary btn-sm" data-confirm="Approve this applicant and create their login account?">Approve</button>
                </form>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                  <input type="hidden" name="action" value="reject">
                  <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Reject this application?">Reject</button>
                </form>
              </div>
            <?php else: ?>
              <span class="form-note"><?= $a['status'] === 'approved' ? 'Account granted' : 'Not approved' ?></span>
              <?php if ($a['status'] === 'approved' && $a['user_id']): ?>
                <a href="<?= url('/admin/alumni/password.php?id=' . (int) $a['id']) ?>" class="btn btn-ghost btn-sm" style="margin-left:8px;">Change Password</a>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="form-note">No applications yet. Applicants use the public Alumni page.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>