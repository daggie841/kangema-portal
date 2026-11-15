<?php
/**
 * includes/calendar.php
 * Shared logic for the School Calendar Management System.
 *
 * The module reuses the existing academic years/terms, student registry,
 * class enrolments and staff roles. Public pages, the parent portal and
 * the admin workflow all call these helpers so visibility rules are
 * enforced in one place.
 */
require_once __DIR__ . '/attendance.php';

/* ---------------------------------------------------------------- Terms */

function cal_terms(): array {
    try {
        return db_query('SELECT * FROM attendance_terms ORDER BY year DESC, term DESC')->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_terms failed: ' . $e->getMessage());
        return [];
    }
}

function cal_term(int $term, int $year): ?array {
    try {
        $row = db_query('SELECT * FROM attendance_terms WHERE term = ? AND year = ? LIMIT 1', [$term, $year])->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_term failed: ' . $e->getMessage());
        return null;
    }
}

function cal_current_term(): array {
    foreach (cal_terms() as $t) {
        if (!empty($t['is_active'])) {
            return $t;
        }
    }
    $terms = cal_terms();
    if ($terms) {
        return $terms[0];
    }
    $y = (int) date('Y');
    return ['id' => 0, 'term' => 1, 'year' => $y, 'starts_on' => null, 'ends_on' => null, 'midterm_starts_on' => null, 'midterm_ends_on' => null, 'is_active' => 1];
}

function cal_term_label(int $term, int $year): string {
    return 'Term ' . $term . ' ' . $year;
}

function cal_academic_years(): array {
    try {
        return db_query('SELECT * FROM academic_years ORDER BY year DESC')->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_academic_years failed: ' . $e->getMessage());
        return [];
    }
}

/* ----------------------------------------------------------- Categories */

function cal_categories(bool $activeOnly = true): array {
    try {
        $sql = 'SELECT * FROM calendar_event_categories';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, name ASC';
        return db_query($sql)->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_categories failed: ' . $e->getMessage());
        return [];
    }
}

function cal_category(?int $id): ?array {
    if (!$id) {
        return null;
    }
    try {
        $row = db_query('SELECT * FROM calendar_event_categories WHERE id = ? LIMIT 1', [$id])->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_category failed: ' . $e->getMessage());
        return null;
    }
}

/* --------------------------------------------------------- Status labels */

function cal_statuses(): array {
    return [
        'draft' => 'Draft',
        'pending' => 'Pending Approval',
        'approved' => 'Approved',
        'published' => 'Published',
        'rejected' => 'Rejected',
        'postponed' => 'Postponed',
        'cancelled' => 'Cancelled',
    ];
}

function cal_status_label(?string $status): string {
    return cal_statuses()[$status ?? ''] ?? ucfirst((string) $status);
}

function cal_status_class(?string $status): string {
    switch ($status) {
        case 'published':
            return 'success';
        case 'approved':
            return 'info';
        case 'pending':
        case 'postponed':
            return 'warning';
        case 'rejected':
        case 'cancelled':
            return 'danger';
        default:
            return 'neutral';
    }
}

function cal_visibility_label(?string $visibility): string {
    return $visibility === 'parents' ? 'Parents only' : 'Public';
}

function cal_scope_label(?string $scope): string {
    switch ($scope) {
        case 'classes':
            return 'Selected classes';
        case 'students':
            return 'Selected students';
        default:
            return 'Entire school';
    }
}

/* ------------------------------------------------------------ Permissions */

function cal_is_manager(): bool {
    return has_role(['academic_manager', 'super_admin']);
}

function cal_can_submit(): bool {
    return has_role(['teacher', 'academic_manager', 'super_admin']);
}

function cal_can_edit_event(array $event): bool {
    if (cal_is_manager()) {
        return true;
    }
    return (int) ($event['created_by'] ?? 0) === (int) (current_user()['id'] ?? 0)
        && in_array($event['status'] ?? '', ['draft', 'rejected'], true);
}

function cal_can_view_admin_event(array $event): bool {
    return cal_is_manager()
        || (int) ($event['created_by'] ?? 0) === (int) (current_user()['id'] ?? 0);
}

/* --------------------------------------------------------------- Classes */

function cal_class_options(): array {
    $labels = [];
    foreach (att_defined_classes(true) as $c) {
        $labels[] = att_class_label((int) $c['form'], $c['stream']);
    }
    $labels = array_values(array_unique(array_filter($labels)));
    try {
        $rows = db_query("SELECT DISTINCT class_label FROM attendance_enrollments WHERE status = 'active' AND class_label IS NOT NULL AND class_label <> '' ORDER BY class_label")->fetchAll();
        foreach ($rows as $r) {
            if (!in_array($r['class_label'], $labels, true)) {
                $labels[] = $r['class_label'];
            }
        }
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_class_options failed: ' . $e->getMessage());
    }
    return $labels;
}

function cal_students(): array {
    try {
        return db_query('SELECT id, full_name, admission_no FROM attendance_students ORDER BY full_name ASC')->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_students failed: ' . $e->getMessage());
        return [];
    }
}

function cal_student_current_class(int $studentId, ?int $term = null, ?int $year = null): ?array {
    static $cache = [];
    $term = $term ?? (int) cal_current_term()['term'];
    $year = $year ?? (int) cal_current_term()['year'];
    $key = $studentId . ':' . $term . ':' . $year;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $row = db_query(
            "SELECT * FROM attendance_enrollments WHERE student_id = ? AND term = ? AND year = ? AND status = 'active' ORDER BY id DESC LIMIT 1",
            [$studentId, $term, $year]
        )->fetch();
        if (!$row) {
            $row = db_query(
                "SELECT * FROM attendance_enrollments WHERE student_id = ? AND status = 'active' ORDER BY year DESC, term DESC, id DESC LIMIT 1",
                [$studentId]
            )->fetch();
        }
        $cache[$key] = $row ?: null;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_student_current_class failed: ' . $e->getMessage());
        $cache[$key] = null;
    }
    return $cache[$key];
}

function cal_student(int $studentId): ?array {
    try {
        $row = db_query('SELECT * FROM attendance_students WHERE id = ? LIMIT 1', [$studentId])->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_student failed: ' . $e->getMessage());
        return null;
    }
}

/* --------------------------------------------------------------- Events */

function cal_event(int $id): ?array {
    try {
        $row = db_query('SELECT * FROM calendar_events WHERE id = ? LIMIT 1', [$id])->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_event failed: ' . $e->getMessage());
        return null;
    }
}

function cal_event_targets(int $eventId): array {
    $out = ['classes' => [], 'student_ids' => [], 'students' => []];
    try {
        $rows = db_query('SELECT * FROM calendar_event_targets WHERE event_id = ? ORDER BY id', [$eventId])->fetchAll();
        foreach ($rows as $r) {
            if ($r['target_type'] === 'class' && $r['class_label']) {
                $out['classes'][] = $r['class_label'];
            } elseif ($r['target_type'] === 'student' && $r['student_id']) {
                $out['student_ids'][] = (int) $r['student_id'];
            }
        }
        if ($out['student_ids']) {
            $ids = array_map('intval', $out['student_ids']);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $out['students'] = db_query('SELECT id, full_name, admission_no FROM attendance_students WHERE id IN (' . $ph . ') ORDER BY full_name', $ids)->fetchAll();
        }
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_event_targets failed: ' . $e->getMessage());
    }
    return $out;
}

function cal_target_summary(array $event, ?array $targets = null): string {
    $targets = $targets ?? cal_event_targets((int) $event['id']);
    if (($event['audience_scope'] ?? 'school') === 'school') {
        return 'Entire school';
    }
    $parts = [];
    if ($targets['classes']) {
        $parts[] = implode(', ', $targets['classes']);
    }
    if ($targets['students']) {
        $names = array_map(static fn($s) => $s['full_name'], $targets['students']);
        $parts[] = implode(', ', $names);
    }
    return $parts ? implode(' · ', $parts) : cal_scope_label($event['audience_scope'] ?? 'school');
}

function cal_event_is_published(array $event): bool {
    return !empty($event['published_at'])
        && in_array($event['status'] ?? '', ['published', 'postponed', 'cancelled'], true);
}

function cal_event_when(array $event): string {
    $start = $event['start_date'] ?? '';
    $end = $event['end_date'] ?? '';
    $out = format_date($start, 'd M Y');
    if ($end && $end !== $start) {
        $out .= ' – ' . format_date($end, 'd M Y');
    }
    if (empty($event['all_day'])) {
        if (!empty($event['start_time'])) {
            $out .= ' · ' . date('g:i A', strtotime($event['start_time']));
            if (!empty($event['end_time'])) {
                $out .= '–' . date('g:i A', strtotime($event['end_time']));
            }
        }
    }
    return $out;
}

function cal_event_dates(array $event): array {
    $start = $event['start_date'] ?? null;
    if (!$start) {
        return [];
    }
    $end = $event['end_date'] ?? $start;
    if (!$end || $end < $start) {
        $end = $start;
    }
    $dates = [];
    try {
        $d = new DateTime($start);
        $stop = new DateTime($end);
        $stop->modify('+1 day');
        while ($d < $stop) {
            $dates[] = $d->format('Y-m-d');
            $d->modify('+1 day');
        }
    } catch (Throwable $e) {
        return [$start];
    }
    return $dates;
}

function cal_record_update(int $eventId, string $type, ?array $old = null, ?array $new = null, string $reason = '', string $details = ''): void {
    try {
        db_query(
            'INSERT INTO calendar_event_updates (event_id, changed_by, change_type, old_status, new_status, old_start_date, old_end_date, new_start_date, new_end_date, reason, details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $eventId,
                current_user()['id'] ?? null,
                $type,
                $old['status'] ?? null,
                $new['status'] ?? null,
                $old['start_date'] ?? null,
                $old['end_date'] ?? null,
                $new['start_date'] ?? null,
                $new['end_date'] ?? null,
                $reason !== '' ? mb_substr($reason, 0, 500) : null,
                $details !== '' ? $details : null,
            ]
        );
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_record_update failed: ' . $e->getMessage());
    }
}

function cal_event_history(int $eventId, int $limit = 50): array {
    try {
        return db_query(
            'SELECT u.*, us.full_name AS actor_name
             FROM calendar_event_updates u
             LEFT JOIN users us ON us.id = u.changed_by
             WHERE u.event_id = ? ORDER BY u.created_at DESC, u.id DESC LIMIT ' . (int) $limit,
            [$eventId]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_event_history failed: ' . $e->getMessage());
        return [];
    }
}

function cal_event_attachments(int $eventId): array {
    try {
        return db_query('SELECT * FROM calendar_event_attachments WHERE event_id = ? ORDER BY id', [$eventId])->fetchAll();
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_event_attachments failed: ' . $e->getMessage());
        return [];
    }
}

/* --------------------------------------------------------- Parent portal */

function cal_parent_children(int $parentId): array {
    try {
        $rows = db_query(
            'SELECT s.id, s.full_name, s.admission_no, ps.relationship
             FROM parent_students ps
             JOIN attendance_students s ON s.id = ps.student_id
             WHERE ps.parent_id = ? AND ps.verified_at IS NOT NULL
             ORDER BY s.full_name ASC',
            [$parentId]
        )->fetchAll();
        foreach ($rows as &$r) {
            $class = cal_student_current_class((int) $r['id']);
            $r['class_label'] = $class['class_label'] ?? null;
        }
        unset($r);
        return $rows;
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_parent_children failed: ' . $e->getMessage());
        return [];
    }
}

function cal_parent_child_ids(int $parentId): array {
    return array_map(static fn($c) => (int) $c['id'], cal_parent_children($parentId));
}

function cal_event_matches_student(array $event, int $studentId, ?array $targets = null): bool {
    if (($event['audience_scope'] ?? 'school') === 'school') {
        return true;
    }
    $targets = $targets ?? cal_event_targets((int) $event['id']);
    if (in_array($studentId, $targets['student_ids'], true)) {
        return true;
    }
    $class = cal_student_current_class($studentId);
    return $class && in_array($class['class_label'], $targets['classes'], true);
}

function cal_parent_can_view_event(array $event, int $parentId, ?int $studentId = null): bool {
    if (!cal_event_is_published($event)) {
        return false;
    }
    if (($event['visibility'] ?? 'public') === 'public') {
        return true;
    }
    $children = cal_parent_child_ids($parentId);
    if ($studentId !== null) {
        if (!in_array($studentId, $children, true)) {
            return false;
        }
        return cal_event_matches_student($event, $studentId);
    }
    foreach ($children as $childId) {
        if (cal_event_matches_student($event, $childId)) {
            return true;
        }
    }
    return false;
}

/** Parents who should receive a notification for this event. */
function cal_event_target_parents(array $event): array {
    $scope = $event['audience_scope'] ?? 'school';
    $targets = cal_event_targets((int) $event['id']);
    $term = cal_current_term();
    try {
        if ($scope === 'students') {
            if (!$targets['student_ids']) {
                return [];
            }
            $ids = array_map('intval', $targets['student_ids']);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $rows = db_query(
                'SELECT p.id AS parent_id, p.full_name, p.email, ps.student_id
                 FROM parent_accounts p
                 JOIN parent_students ps ON ps.parent_id = p.id
                 WHERE p.is_active = 1 AND ps.verified_at IS NOT NULL AND ps.student_id IN (' . $ph . ')',
                $ids
            )->fetchAll();
        } elseif ($scope === 'classes') {
            if (!$targets['classes']) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($targets['classes']), '?'));
            $params = array_merge($targets['classes'], [(int) $term['term'], (int) $term['year']]);
            $rows = db_query(
                "SELECT p.id AS parent_id, p.full_name, p.email, ps.student_id
                 FROM parent_accounts p
                 JOIN parent_students ps ON ps.parent_id = p.id
                 JOIN attendance_enrollments e ON e.student_id = ps.student_id AND e.status = 'active'
                 WHERE p.is_active = 1 AND ps.verified_at IS NOT NULL
                   AND e.class_label IN (" . $ph . ') AND e.term = ? AND e.year = ?',
                $params
            )->fetchAll();
        } else {
            $rows = db_query(
                "SELECT p.id AS parent_id, p.full_name, p.email, ps.student_id
                 FROM parent_accounts p
                 JOIN parent_students ps ON ps.parent_id = p.id
                 WHERE p.is_active = 1 AND ps.verified_at IS NOT NULL"
            )->fetchAll();
        }
    } catch (Throwable $e) {
        khs_log('calendar', 'cal_event_target_parents failed: ' . $e->getMessage());
        return [];
    }

    $seen = [];
    $out = [];
    foreach ($rows as $r) {
        $pid = (int) $r['parent_id'];
        if (isset($seen[$pid])) {
            continue;
        }
        $seen[$pid] = true;
        $out[] = $r;
    }
    return $out;
}

/**
 * Create portal notifications and send email for an event change.
 * Never throws: a failed notification must not block publishing.
 */
function cal_notify_event(array $event, string $kind = 'published'): void {
    if (empty($event['notify_parents'])) {
        return;
    }
    $category = cal_category((int) ($event['category_id'] ?? 0));
    if ($category && empty($category['notify_parents'])) {
        return;
    }

    $parents = cal_event_target_parents($event);
    if (!$parents) {
        return;
    }

    $subjectPrefix = [
        'published' => 'New school activity',
        'updated' => 'Updated school activity',
        'postponed' => 'Postponed school activity',
        'cancelled' => 'Cancelled school activity',
    ][$kind] ?? 'School activity update';

    $origin = preg_match('#^https?://[^/]+#i', (string) APP_URL, $m) ? $m[0] : rtrim((string) APP_URL, '/');
    $link = $origin . url('/parent/event.php?id=' . (int) $event['id']);
    $when = cal_event_when($event);
    $body = $subjectPrefix . ': ' . $event['title'] . "\n\n"
          . 'Date: ' . $when . "\n"
          . ($event['venue'] ? 'Venue: ' . $event['venue'] . "\n" : '')
          . ($event['instructions'] ? "\n" . $event['instructions'] . "\n" : '')
          . "\nView details in the Parent Portal:\n" . $link . "\n\n"
          . setting('school_name', APP_NAME);

    foreach ($parents as $p) {
        $parentId = (int) $p['parent_id'];
        $studentId = (int) ($p['student_id'] ?? 0) ?: null;

        try {
            db_query(
                "INSERT IGNORE INTO calendar_notifications (event_id, parent_id, student_id, channel, kind, status, sent_at)
                 VALUES (?, ?, ?, 'portal', ?, 'sent', NOW())",
                [(int) $event['id'], $parentId, $studentId, $kind]
            );
        } catch (Throwable $e) {
            khs_log('calendar', 'Portal notification insert failed: ' . $e->getMessage());
        }

        if (empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        try {
            db_query(
                "INSERT IGNORE INTO calendar_notifications (event_id, parent_id, student_id, channel, kind, status)
                 VALUES (?, ?, ?, 'email', ?, 'pending')",
                [(int) $event['id'], $parentId, $studentId, $kind]
            );
            $sent = khs_mail($p['email'], $subjectPrefix . ': ' . $event['title'], $body);
            db_query(
                "UPDATE calendar_notifications SET status = ?, sent_at = NOW(), error_message = ?
                 WHERE event_id = ? AND parent_id = ? AND channel = 'email' AND kind = ?",
                [$sent ? 'sent' : 'failed', $sent ? null : 'Mail transport rejected the message', (int) $event['id'], $parentId, $kind]
            );
        } catch (Throwable $e) {
            khs_log('calendar', 'Email notification failed: ' . $e->getMessage());
        }
    }
}
