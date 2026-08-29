<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_role(['super_admin']);

$pageTitle = 'School Settings';
$activeSidebar = 'settings';
$errors = [];

$editableKeys = [
    'school_name' => 'School Name',
    'school_motto' => 'School Motto',
    'school_tagline' => 'Tagline',
    'school_intro' => 'Homepage Introduction',
    'principal_welcome' => "Principal's Welcome Message",
    'years_of_excellence' => 'Years of Excellence (stat)',
    'student_population' => 'Student Population (stat)',
    'alumni_count' => 'Alumni Count (stat)',
    'physical_address' => 'Physical Address',
    'postal_address' => 'Postal Address',
    'phone_primary' => 'Primary Phone',
    'email_primary' => 'Primary Email',
    'vision' => 'Vision Statement',
    'mission' => 'Mission Statement',
    'google_maps_embed' => 'Google Maps Embed (paste embed link or iframe code)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        foreach ($editableKeys as $key => $label) {
            $value = $_POST[$key] ?? '';
            // google_maps_embed is trusted admin-only HTML (an iframe embed code), not shown to non-admins unescaped elsewhere.
            $value = $key === 'google_maps_embed' ? trim($value) : clean($value);
            $exists = db_query('SELECT id FROM school_settings WHERE setting_key = ?', [$key])->fetch();
            if ($exists) {
                db_query('UPDATE school_settings SET setting_value = ? WHERE setting_key = ?', [$value, $key]);
            } else {
                db_query('INSERT INTO school_settings (setting_key, setting_value) VALUES (?, ?)', [$key, $value]);
            }
        }
        audit('update', 'school_settings', null, 'General settings updated');
        flash_set('success', 'Settings updated successfully.');
        redirect('/admin/settings/general.php');
    } catch (Throwable $e) {
        khs_log('database', 'Settings save failed: ' . $e->getMessage());
        $errors[] = 'Could not save settings. The error has been logged.';
    }
}

try {
    $rows = db_query('SELECT setting_key, setting_value FROM school_settings')->fetchAll();
    $values = [];
    foreach ($rows as $row) { $values[$row['setting_key']] = $row['setting_value']; }
} catch (Throwable $e) {
    khs_log('app', 'Load settings failed: ' . $e->getMessage());
    $values = [];
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Homepage &amp; School Settings</h3></div>
  <p class="form-note">Changes here update the public website immediately &mdash; no code changes required.</p>
  <?php foreach ($errors as $err): ?><div class="alert show" style="background:var(--color-danger-tint);color:var(--color-danger);border:1px solid var(--color-danger);"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="max-width:680px;">
    <?= csrf_field() ?>
    <?php foreach ($editableKeys as $key => $label): ?>
      <div class="form-group">
        <label for="<?= e($key) ?>"><?= e($label) ?></label>
        <?php if (in_array($key, ['school_intro', 'principal_welcome', 'google_maps_embed'], true)): ?>
          <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $key === 'google_maps_embed' ? 3 : 4 ?>"><?= e($values[$key] ?? '') ?></textarea>
          <?php if ($key === 'google_maps_embed'): ?><p class="form-note" style="margin-top:4px;">Paste the Google Maps embed URL (e.g. <code>https://www.google.com/maps/embed?pb=...</code>) or the full &lt;iframe&gt; code. It displays statically inside the map frame on the Contact page.</p><?php endif; ?>
        <?php else: ?>
          <input id="<?= e($key) ?>" name="<?= e($key) ?>" type="text" value="<?= e($values[$key] ?? '') ?>">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Save Settings</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
