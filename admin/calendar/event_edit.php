<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

$pageTitle = 'Calendar Activity';
$activeSidebar = 'calEvents';

$id = (int) ($_GET['id'] ?? 0);
$event = $id > 0 ? cal_event($id) : null;
if ($id > 0 && !$event) {
    flash_set('error', 'That activity could not be found.');
    redirect('/admin/calendar/events.php');
}
if ($event && !cal_can_edit_event($event)) {
    flash_set('error', 'You cannot edit this activity in its current state.');
    redirect('/admin/calendar/event_view.php?id=' . $id);
}
if (!$event && !cal_can_submit()) {
    flash_set('error', 'You are not allowed to create calendar activities.');
    redirect('/admin/calendar/index.php');
}

$errors = [];
$warnings = [];
$currentTerm = cal_current_term();
$form = $event ?: [
    'id' => 0,
    'year' => (int) $currentTerm['year'],
    'term' => (int) $currentTerm['term'],
    'category_id' => 0,
    'title' => '',
    'description' => '',
    'start_date' => '',
    'end_date' => '',
    'start_time' => '',
    'end_time' => '',
    'all_day' => 0,
    'venue' => '',
    'audience_scope' => 'school',
    'visibility' => 'public',
    'instructions' => '',
    'department' => '',
    'notify_parents' => 1,
    'status' => 'draft',
];
$targets = $event ? cal_event_targets((int) $event['id']) : ['classes' => [], 'student_ids' => [], 'students' => []];

function cal_event_unique_slug(string $title, int $year, int $ignoreId = 0): string {
    $base = slugify($title);
    if ($base === '') {
        $base = 'activity';
    }
    $base = mb_substr($base, 0, 170);
    $candidate = $base;
    $n = 2;
    while (true) {
        try {
            $row = db_query('SELECT id FROM calendar_events WHERE slug = ? AND year = ? AND id <> ? LIMIT 1', [$candidate, $year, $ignoreId])->fetch();
        } catch (Throwable $e) {
            return $candidate;
        }
        if (!$row) {
            return $candidate;
        }
        $candidate = $base . '-' . $n;
        $n++;
    }
}

function cal_valid_time(?string $t): bool {
    return is_string($t) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $t) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form = [
        'id' => $id,
        'year' => (int) ($_POST['year'] ?? 0),
        'term' => (int) ($_POST['term'] ?? 0),
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'title' => trim((string) ($_POST['title'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'start_date' => (string) ($_POST['start_date'] ?? ''),
        'end_date' => (string) ($_POST['end_date'] ?? ''),
        'start_time' => (string) ($_POST['start_time'] ?? ''),
        'end_time' => (string) ($_POST['end_time'] ?? ''),
        'all_day' => isset($_POST['all_day']) ? 1 : 0,
        'venue' => trim((string) ($_POST['venue'] ?? '')),
        'audience_scope' => (string) ($_POST['audience_scope'] ?? 'school'),
        'visibility' => (string) ($_POST['visibility'] ?? 'public'),
        'instructions' => trim((string) ($_POST['instructions'] ?? '')),
        'department' => trim((string) ($_POST['department'] ?? '')),
        'notify_parents' => isset($_POST['notify_parents']) ? 1 : 0,
        'status' => $event['status'] ?? 'draft',
    ];
    $selectedClasses = array_values(array_filter(array_map('trim', (array) ($_POST['classes'] ?? []))));
    $selectedStudents = array_values(array_unique(array_map('intval', (array) ($_POST['student_ids'] ?? []))));
    $intent = (string) ($_POST['intent'] ?? 'draft');

    if (!in_array($form['audience_scope'], ['school', 'classes', 'students'], true)) {
        $form['audience_scope'] = 'school';
    }
    if (!in_array($form['visibility'], ['public', 'parents'], true)) {
        $form['visibility'] = 'public';
    }

    if ($form['title'] === '' || mb_strlen($form['title']) < 4) {
        $errors[] = 'Enter an activity title (at least 4 characters).';
    }
    if (mb_strlen($form['title']) > 180) {
        $errors[] = 'The activity title cannot be longer than 180 characters.';
    }
    $termRow = cal_term($form['term'], $form['year']);
    if (!$termRow) {
        $errors[] = 'Choose an academic year and term that exist. Create the term first on the Academic Years & Terms page.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['start_date'])) {
        $errors[] = 'Enter a valid start date.';
    }
    if ($form['end_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['end_date'])) {
        $errors[] = 'Enter a valid end date, or leave it blank for a single-day activity.';
    }
    if ($form['end_date'] !== '' && $form['start_date'] !== '' && $form['end_date'] < $form['start_date']) {
        $errors[] = 'The end date cannot be before the start date.';
    }
    if (!$form['all_day']) {
        if ($form['start_time'] !== '' && !cal_valid_time($form['start_time'])) {
            $errors[] = 'Enter a valid start time.';
        }
        if ($form['end_time'] !== '' && !cal_valid_time($form['end_time'])) {
            $errors[] = 'Enter a valid end time.';
        }
        if ($form['start_time'] !== '' && $form['end_time'] !== '' && $form['end_time'] <= $form['start_time']) {
            $errors[] = 'The finishing time must be after the starting time.';
        }
    } else {
        $form['start_time'] = '';
        $form['end_time'] = '';
    }
    if ($form['audience_scope'] === 'classes' && !$selectedClasses) {
        $errors[] = 'Choose at least one class for this activity.';
    }
    if ($form['audience_scope'] === 'students' && !$selectedStudents) {
        $errors[] = 'Choose at least one student for this activity.';
    }
    if (!$form['category_id'] || !cal_category($form['category_id'])) {
        $form['category_id'] = 0;
        $warnings[] = 'This activity has no category. It will still appear on the calendar.';
    }
    if ($termRow && $form['start_date'] && ($form['start_date'] < $termRow['starts_on'] || $form['start_date'] > $termRow['ends_on'])) {
        $warnings[] = 'The start date falls outside the published dates for ' . cal_term_label($form['term'], $form['year']) . '. Check that this is intended.';
    }
    if ($form['visibility'] === 'parents' && $form['audience_scope'] === 'school') {
        $warnings[] = 'This activity is for parents only but is addressed to the whole school, so every verified parent will see it.';
    }

    if ($intent === 'submit' && !cal_can_submit()) {
        $errors[] = 'You are not allowed to submit this activity.';
    }
    if ($intent === 'publish' && !cal_is_manager()) {
        $errors[] = 'Only the Academic Manager can publish activities.';
    }

    if (!$errors) {
        $old = $event;
        $slug = cal_event_unique_slug($form['title'], $form['year'], $id);
        $status = $event['status'] ?? 'draft';
        $isManager = cal_is_manager();

        // Teachers editing a rejected activity start a fresh draft.
        if ($status === 'rejected' && !$isManager) {
            $status = 'draft';
        }

        $newStatus = $status;
        if ($intent === 'submit') {
            $newStatus = 'pending';
        } elseif ($intent === 'publish' && $isManager) {
            $newStatus = 'published';
        }

        db()->beginTransaction();
        $params = [
            $form['year'], $form['term'], $form['category_id'] ?: null, $form['title'], $slug,
            $form['description'] !== '' ? $form['description'] : null,
            $form['start_date'], $form['end_date'] !== '' ? $form['end_date'] : null,
            $form['start_time'] !== '' ? $form['start_time'] : null,
            $form['end_time'] !== '' ? $form['end_time'] : null,
            $form['all_day'], $form['venue'] !== '' ? mb_substr($form['venue'], 0, 180) : null,
            $form['audience_scope'], $form['visibility'],
            $form['instructions'] !== '' ? $form['instructions'] : null,
            $form['department'] !== '' ? mb_substr($form['department'], 0, 120) : null,
            $form['notify_parents'], $newStatus,
        ];
        if ($id > 0) {
            db_query(
                'UPDATE calendar_events SET year = ?, term = ?, category_id = ?, title = ?, slug = ?, description = ?, start_date = ?, end_date = ?, start_time = ?, end_time = ?, all_day = ?, venue = ?, audience_scope = ?, visibility = ?, instructions = ?, department = ?, notify_parents = ?, status = ?, updated_at = NOW() WHERE id = ?',
                array_merge($params, [$id])
            );
        } else {
            $params[] = current_user()['id'] ?? null;
            db_query(
                'INSERT INTO calendar_events (year, term, category_id, title, slug, description, start_date, end_date, start_time, end_time, all_day, venue, audience_scope, visibility, instructions, department, notify_parents, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                $params
            );
            $id = (int) db()->lastInsertId();
        }

        if ($intent === 'submit') {
            db_query('UPDATE calendar_events SET submitted_at = NOW(), rejection_reason = NULL, rejected_by = NULL, rejected_at = NULL WHERE id = ?', [$id]);
        }
        if ($intent === 'publish' && $isManager) {
            db_query('UPDATE calendar_events SET submitted_at = COALESCE(submitted_at, NOW()), approved_by = ?, approved_at = COALESCE(approved_at, NOW()), published_by = ?, published_at = NOW() WHERE id = ?', [current_user()['id'] ?? null, current_user()['id'] ?? null, $id]);
        }

        db_query('DELETE FROM calendar_event_targets WHERE event_id = ?', [$id]);
        if ($form['audience_scope'] === 'classes') {
            foreach (array_unique($selectedClasses) as $label) {
                db_query('INSERT IGNORE INTO calendar_event_targets (event_id, target_type, class_label) VALUES (?, ?, ?)', [$id, 'class', mb_substr($label, 0, 80)]);
            }
        } elseif ($form['audience_scope'] === 'students') {
            foreach ($selectedStudents as $sid) {
                if ($sid > 0) {
                    db_query('INSERT IGNORE INTO calendar_event_targets (event_id, target_type, student_id) VALUES (?, ?, ?)', [$id, 'student', $sid]);
                }
            }
        }

        $attachment = handle_upload('attachment', 'calendar', ALLOWED_DOCUMENT_TYPES);
        if ($attachment) {
            db_query(
                'INSERT INTO calendar_event_attachments (event_id, file_path, original_name, uploaded_by) VALUES (?, ?, ?, ?)',
                [$id, $attachment, mb_substr((string) ($_FILES['attachment']['name'] ?? 'notice.pdf'), 0, 255), current_user()['id'] ?? null]
            );
        }

        $fresh = cal_event($id);
        if ($old) {
            $dateChanged = $old['start_date'] !== $fresh['start_date'] || ($old['end_date'] ?? '') !== ($fresh['end_date'] ?? '');
            $timeChanged = ($old['start_time'] ?? '') !== ($fresh['start_time'] ?? '') || ($old['end_time'] ?? '') !== ($fresh['end_time'] ?? '');
            if ($dateChanged) {
                cal_record_update($id, 'rescheduled', $old, $fresh, 'Dates changed while editing', 'Previous date: ' . cal_event_when($old));
            } elseif ($timeChanged || ($old['venue'] ?? '') !== ($fresh['venue'] ?? '')) {
                cal_record_update($id, 'edited', $old, $fresh, 'Activity details changed', 'Time or venue updated');
            }
            if ($old['status'] !== $fresh['status']) {
                cal_record_update($id, 'status_change', $old, $fresh, '', 'Status changed from ' . cal_status_label($old['status']) . ' to ' . cal_status_label($fresh['status']));
            }
            if (($dateChanged || $timeChanged) && cal_event_is_published($fresh)) {
                cal_notify_event($fresh, 'updated');
            }
        } else {
            cal_record_update($id, 'created', null, $fresh, '', 'Activity created');
        }

        db()->commit();
        audit('save', 'calendar_event', $id, ($old ? 'Updated' : 'Created') . ' calendar activity: ' . $fresh['title']);

        if ($newStatus === 'published' && (!$old || $old['status'] !== 'published')) {
            cal_notify_event($fresh, 'published');
        }

        flash_set('success', $newStatus === 'pending'
            ? 'Activity saved and submitted for approval.'
            : ($newStatus === 'published' ? 'Activity saved and published.' : 'Activity saved.'));
        redirect('/admin/calendar/event_view.php?id=' . $id);
    }
}

$years = cal_academic_years();
$categories = cal_categories(false);
$classes = cal_class_options();
$students = cal_students();
$termOptions = [];
foreach (cal_terms() as $t) {
    $termOptions[(int) $t['year']][(int) $t['term']] = $t;
}
require __DIR__ . '/../../includes/admin_header.php';
?>
<?= khs_alerts($errors, '', $warnings) ?>

<div class="panel">
  <div class="panel-head">
    <h3><?= $id > 0 ? 'Edit Activity' : 'New Activity' ?></h3>
    <div>
      <?php if ($id > 0): ?><a class="card-link" href="<?= url('/admin/calendar/event_view.php') ?>?id=<?= $id ?>">View activity</a> &nbsp;|&nbsp; <?php endif; ?>
      <a class="card-link" href="<?= url('/admin/calendar/events.php') ?>">All activities</a>
    </div>
  </div>
  <?php if ($event && cal_event_is_published($event)): ?>
    <div class="alert show alert-info" role="status">This activity is already published. Changing its dates or times sends an update to affected parents and records the change in the activity history.</div>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-row">
      <div class="form-group"><label for="e-title">Activity title</label><input id="e-title" name="title" type="text" maxlength="180" value="<?= e($form['title']) ?>" required></div>
      <div class="form-group"><label for="e-category">Category</label>
        <select id="e-category" name="category_id">
          <option value="0">— No category —</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $form['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= empty($c['is_active']) ? ' (hidden)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group"><label for="e-year">Academic year</label>
        <select id="e-year" name="year" required>
          <?php foreach ($years as $y): ?><option value="<?= (int) $y['year'] ?>" <?= (int) $form['year'] === (int) $y['year'] ? 'selected' : '' ?>><?= (int) $y['year'] ?><?= ($y['status'] ?? '') === 'closed' ? ' (closed)' : '' ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label for="e-term">Term</label>
        <select id="e-term" name="term" required>
          <?php for ($t = 1; $t <= 3; $t++): ?>
            <?php if (isset($termOptions[(int) $form['year']][$t])): ?>
              <option value="<?= $t ?>" <?= (int) $form['term'] === $t ? 'selected' : '' ?>>Term <?= $t ?> (<?= e(format_date($termOptions[(int) $form['year']][$t]['starts_on'], 'd M')) ?> – <?= e(format_date($termOptions[(int) $form['year']][$t]['ends_on'], 'd M Y')) ?>)</option>
            <?php endif; ?>
          <?php endfor; ?>
          <?php if (empty($termOptions[(int) $form['year']])): ?><option value="<?= (int) $form['term'] ?>">Term <?= (int) $form['term'] ?></option><?php endif; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group"><label for="e-start">Start date</label><input id="e-start" name="start_date" type="date" value="<?= e($form['start_date']) ?>" required></div>
      <div class="form-group"><label for="e-end">End date <span class="form-note" style="display:inline;">(blank for one day)</span></label><input id="e-end" name="end_date" type="date" value="<?= e($form['end_date'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="e-from">Starts at</label><input id="e-from" name="start_time" type="time" value="<?= e($form['start_time'] ?? '') ?>"></div>
      <div class="form-group"><label for="e-to">Ends at</label><input id="e-to" name="end_time" type="time" value="<?= e($form['end_time'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="all_day" value="1" <?= !empty($form['all_day']) ? 'checked' : '' ?>> All-day activity (hides the times)</label></div>

    <div class="form-row">
      <div class="form-group"><label for="e-venue">Venue</label><input id="e-venue" name="venue" type="text" maxlength="180" value="<?= e($form['venue'] ?? '') ?>" placeholder="e.g. Main Hall"></div>
      <div class="form-group"><label for="e-department">Department / organiser</label><input id="e-department" name="department" type="text" maxlength="120" value="<?= e($form['department'] ?? '') ?>" placeholder="e.g. Academic Office"></div>
    </div>

    <div class="form-group"><label for="e-description">Description</label><textarea id="e-description" name="description" rows="5"><?= e($form['description'] ?? '') ?></textarea></div>
    <div class="form-group"><label for="e-instructions">Instructions or notice to parents (restricted details)</label><textarea id="e-instructions" name="instructions" rows="4"><?= e($form['instructions'] ?? '') ?></textarea><p class="form-note">Instructions are only shown to signed-in parents on an activity page. They never appear on public pages or the PDF.</p></div>

    <div class="form-row">
      <div class="form-group"><label for="e-scope">Audience</label>
        <select id="e-scope" name="audience_scope">
          <option value="school" <?= $form['audience_scope'] === 'school' ? 'selected' : '' ?>>Entire school</option>
          <option value="classes" <?= $form['audience_scope'] === 'classes' ? 'selected' : '' ?>>Selected classes</option>
          <option value="students" <?= $form['audience_scope'] === 'students' ? 'selected' : '' ?>>Selected students</option>
        </select>
      </div>
      <div class="form-group"><label for="e-visibility">Visibility</label>
        <select id="e-visibility" name="visibility">
          <option value="public" <?= $form['visibility'] === 'public' ? 'selected' : '' ?>>Public — everyone</option>
          <option value="parents" <?= $form['visibility'] === 'parents' ? 'selected' : '' ?>>Parents only — signed-in, targeted parents</option>
        </select>
      </div>
    </div>

    <div class="form-group"><label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="notify_parents" value="1" <?= !empty($form['notify_parents']) ? 'checked' : '' ?>> Notify affected parents by portal and email (category must also allow it)</label></div>

    <div class="panel" style="background:var(--color-surface-alt);box-shadow:none;margin:12px 0 18px;">
      <h4 style="margin-top:0;">Audience targets</h4>
      <p class="form-note">Only used when the audience is “Selected classes” or “Selected students”. Student names are never shown on public pages.</p>
      <div class="form-group">
        <label for="e-classes">Classes</label>
        <select id="e-classes" name="classes[]" multiple size="6">
          <?php foreach ($classes as $label): ?>
            <option value="<?= e($label) ?>" <?= in_array($label, $targets['classes'], true) ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="e-students">Students</label>
        <select id="e-students" name="student_ids[]" multiple size="8">
          <?php foreach ($students as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= in_array((int) $s['id'], $targets['student_ids'], true) ? 'selected' : '' ?>><?= e($s['full_name']) ?><?= $s['admission_no'] ? ' — ' . e($s['admission_no']) : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group"><label for="e-attachment">Attach a notice (PDF, optional)</label><input id="e-attachment" name="attachment" type="file" accept="application/pdf"><p class="form-note">Maximum 5MB. Attachments are only available to signed-in parents unless the activity is public.</p></div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button type="submit" class="btn btn-primary" name="intent" value="draft">Save Draft</button>
      <button type="submit" class="btn btn-ghost" name="intent" value="submit">Save &amp; Submit for Approval</button>
      <?php if (cal_is_manager()): ?>
        <button type="submit" class="btn btn-danger" name="intent" value="publish">Save &amp; Publish</button>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
