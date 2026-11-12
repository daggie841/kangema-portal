<?php

function att_is_admin(): bool {
    return has_role(['super_admin', 'academic_manager']);
}

function att_forms(): array {
    return [
        9  => 'Grade 9',
        10 => 'Grade 10',
        1  => 'Form 1',
        2  => 'Form 2',
        3  => 'Form 3',
        4  => 'Form 4',
    ];
}

/** Next level in school progression: Grade 9 -> Grade 10 -> Form 1 .. Form 4. */
function att_next_form(int $form): ?int {
    $order = [9, 10, 1, 2, 3, 4];
    $idx = array_search($form, $order, true);
    return $idx === false ? null : ($order[$idx + 1] ?? null);
}

function att_class_label(int $form, ?string $stream): string {
    $base = att_forms()[$form] ?? 'Form ' . $form;
    return ($stream === null || $stream === '') ? $base : $base . ' ' . $stream;
}

/** Classes defined in the centre-managed list (admin/attendance/classes.php). */
function att_defined_classes(bool $activeOnly = true): array {
    try {
        $sql = 'SELECT id, form, stream, is_active FROM attendance_classes';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        $sql .= ' ORDER BY CASE form WHEN 9 THEN 0 WHEN 10 THEN 1 ELSE form + 2 END, stream';
        return db_query($sql)->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_defined_classes failed: ' . $e->getMessage());
        return [];
    }
}

function att_parse_class(string $classLabel): array {
    $form = 0;
    $stream = null;
    if (preg_match('/(?:form|grade)\s+(\d+)/i', $classLabel, $m)) $form = (int) $m[1];
    if (preg_match('/\b(A|B|C|East|West|North|South)\b/i', $classLabel, $m2)) $stream = $m2[1];
    return ['form' => $form, 'stream' => $stream, 'label' => $classLabel];
}

function att_terms(): array {
    try {
        $rows = db_query('SELECT id, term, year, starts_on, ends_on, is_active FROM attendance_terms ORDER BY year DESC, term DESC')->fetchAll();
        if ($rows) return $rows;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_terms failed: ' . $e->getMessage());
    }
    $y = (int) date('Y');
    return [['id' => 0, 'term' => 3, 'year' => $y, 'starts_on' => date('Y-m-d'), 'ends_on' => date('Y-m-d'), 'is_active' => 1]];
}

function att_current_term(): array {
    foreach (att_terms() as $t) {
        if (!empty($t['is_active'])) return $t;
    }
    return att_terms()[0];
}

function att_enrollment(int $studentId, string $class, int $term, int $year): ?array {
    try {
        $row = db_query(
            'SELECT * FROM attendance_enrollments WHERE student_id = ? AND class_label = ? AND term = ? AND year = ? LIMIT 1',
            [$studentId, $class, $term, $year]
        )->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_enrollment failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Current class teacher of a class. Class-teacher assignments persist across
 * terms and years: the newest non-revoked assignment wins, and it is only
 * valid while the teacher account stays active. Passing term/year only
 * selects which assignment row was last confirmed; it does not expire the role.
 */
function att_class_teacher_id(string $class, int $term, int $year): ?int {
    try {
        $row = db_query(
            'SELECT ct.teacher_id
             FROM attendance_class_teachers ct
             JOIN users u ON u.id = ct.teacher_id AND u.is_active = 1
             WHERE ct.class_label = ? AND ct.revoked_at IS NULL
             ORDER BY ct.id DESC LIMIT 1',
            [$class]
        )->fetch();
        return $row ? (int) $row['teacher_id'] : null;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_class_teacher_id failed: ' . $e->getMessage());
        return null;
    }
}

function att_is_class_teacher(int $uid, string $class, int $term, int $year): bool {
    return att_class_teacher_id($class, $term, $year) === $uid;
}

function att_teaching_staff(string $class, int $term, int $year): array {
    try {
        return db_query(
            'SELECT ts.id, ts.subject, ts.teacher_id, u.full_name
             FROM attendance_teaching_staff ts
             JOIN users u ON u.id = ts.teacher_id
             WHERE ts.class_label = ? AND ts.term = ? AND ts.year = ? AND u.is_active = 1
             ORDER BY u.full_name',
            [$class, $term, $year]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_teaching_staff failed: ' . $e->getMessage());
        return [];
    }
}

function att_delegation_active(int $uid, string $class, int $term, int $year, ?string $date = null): bool {
    $d = $date ?? date('Y-m-d');
    try {
        $row = db_query(
            'SELECT id FROM attendance_delegations
             WHERE teacher_id = ? AND class_label = ? AND term = ? AND year = ?
             AND revoked_at IS NULL AND valid_from <= ? AND (valid_until IS NULL OR valid_until >= ?)
             LIMIT 1',
            [$uid, $class, $term, $year, $d, $d]
        )->fetch();
        return (bool) $row;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_delegation_active failed: ' . $e->getMessage());
        return false;
    }
}

function att_can_mark(int $uid, string $class, int $term, int $year, ?string $date = null): bool {
    if (att_is_admin()) return true;
    if (att_is_class_teacher($uid, $class, $term, $year)) return true;
    return att_delegation_active($uid, $class, $term, $year, $date);
}

function att_can_manage_students(int $uid, string $class, int $term, int $year): bool {
    return att_is_admin() || att_is_class_teacher($uid, $class, $term, $year);
}

function att_can_edit_locked(int $uid, string $class, int $term, int $year): bool {
    return att_is_admin() || att_is_class_teacher($uid, $class, $term, $year);
}

function att_can_delegate(int $uid, string $class, int $term, int $year): bool {
    return att_is_admin() || att_is_class_teacher($uid, $class, $term, $year);
}

function att_can_view_sensitive(int $uid, string $class, int $term, int $year): bool {
    return att_is_admin() || att_is_class_teacher($uid, $class, $term, $year);
}

function att_classes_for(int $uid): array {
    return att_classes_for_term($uid, (int) att_current_term()['term'], (int) att_current_term()['year']);
}

function att_classes_for_term(int $uid, int $term, int $year): array {
    $list = [];
    try {
        if (att_is_admin()) {
            $rows = db_query(
                'SELECT class_label FROM attendance_class_teachers WHERE term = ? AND year = ? GROUP BY class_label',
                [$term, $year]
            )->fetchAll();
            foreach ($rows as $r) $list[$r['class_label']] = 1;
            $rows = db_query(
                'SELECT class_label FROM attendance_enrollments WHERE term = ? AND year = ? GROUP BY class_label',
                [$term, $year]
            )->fetchAll();
            foreach ($rows as $r) $list[$r['class_label']] = 1;
            return array_keys($list);
        }
        $rows = db_query(
            'SELECT class_label FROM attendance_class_teachers WHERE teacher_id = ? AND revoked_at IS NULL GROUP BY class_label',
            [$uid]
        )->fetchAll();
        foreach ($rows as $r) {
            // Only the current (newest, non-revoked, active-account) class teacher
            // keeps access — a reassignment hands the class over to the new teacher.
            if (att_class_teacher_id($r['class_label'], $term, $year) === $uid) $list[$r['class_label']] = 1;
        }
        $rows = db_query(
            'SELECT class_label FROM attendance_delegations WHERE teacher_id = ? AND term = ? AND year = ? AND revoked_at IS NULL GROUP BY class_label',
            [$uid, $term, $year]
        )->fetchAll();
        foreach ($rows as $r) $list[$r['class_label']] = 1;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_classes_for_term failed: ' . $e->getMessage());
    }
    return array_keys($list);
}

function att_active_enrollments(string $class, int $term, int $year, ?string $onOrBefore = null): array {
    $date = $onOrBefore ?? date('Y-m-d');
    try {
        return db_query(
            'SELECT e.*, s.full_name, s.admission_no, s.upi, s.gender, s.date_of_birth
             FROM attendance_enrollments e
             JOIN attendance_students s ON s.id = e.student_id
             WHERE e.class_label = ? AND e.term = ? AND e.year = ?
             AND e.enrolled_on <= ?
             AND (e.status = "active" OR e.left_on IS NULL OR e.left_on >= ?)
             ORDER BY s.full_name',
            [$class, $term, $year, $date, $date]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_active_enrollments failed: ' . $e->getMessage());
        return [];
    }
}

function att_register(?string $class, int $term, int $year, string $date): ?array {
    try {
        if ($class === null || $class === '') return null;
        $row = db_query(
            'SELECT * FROM attendance_registers WHERE class_label = ? AND term = ? AND year = ? AND register_date = ? LIMIT 1',
            [$class, $term, $year, $date]
        )->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_register failed: ' . $e->getMessage());
        return null;
    }
}

function att_records_map(?string $class, int $term, int $year, string $date, string $session = 'FULL'): array {
    try {
        $rows = db_query(
            'SELECT * FROM attendance_records WHERE class_label = ? AND term = ? AND year = ? AND attendance_date = ? AND session = ?',
            [$class, $term, $year, $date, $session]
        )->fetchAll();
        $map = [];
        foreach ($rows as $r) $map[(int) $r['student_id']] = $r;
        return $map;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_records_map failed: ' . $e->getMessage());
        return [];
    }
}

/** Day records keyed by student_id regardless of class_label (unique per student/date/session). */
function att_records_for_day(int $term, int $year, string $date, array $studentIds, string $session = 'FULL'): array {
    if (!$studentIds) return [];
    try {
        $ids = array_map('intval', array_values(array_unique($studentIds)));
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $rows = db_query(
            'SELECT * FROM attendance_records WHERE student_id IN (' . $ph . ') AND attendance_date = ? AND session = ?',
            array_merge($ids, [$date, $session])
        )->fetchAll();
        $map = [];
        foreach ($rows as $r) $map[(int) $r['student_id']] = $r;
        return $map;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_records_for_day failed: ' . $e->getMessage());
        return [];
    }
}

function att_school_day_status(int $term, int $year, ?string $date): array {
    $date = $date ?? date('Y-m-d');
    $today = date('Y-m-d');
    $termRow = null;
    foreach (att_terms() as $t) {
        if ((int) $t['term'] === $term && (int) $t['year'] === $year) { $termRow = $t; break; }
    }
    if (!$termRow || !$termRow['starts_on'] || !$termRow['ends_on']) {
        return ['is_school_day' => false, 'label' => 'No calendar entry for this term.', 'reason' => 'outside_term'];
    }
    if ($date < $termRow['starts_on'] || $date > $termRow['ends_on']) {
        return ['is_school_day' => false, 'label' => 'Date is outside the term calendar.', 'reason' => 'outside_term'];
    }
    $override = null;
    try {
        $override = db_query('SELECT * FROM attendance_day_overrides WHERE day_date = ? LIMIT 1', [$date])->fetch();
    } catch (Throwable $e) { $override = null; }
    if ($override) {
        if ((int) $override['is_school_day'] === 0) {
            return ['is_school_day' => false, 'label' => ($override['label'] ?? 'Non-school day'), 'reason' => 'override'];
        }
        return ['is_school_day' => true, 'label' => ($override['label'] ?? 'School day (override)'), 'reason' => 'override'];
    }
    if ($date > $today) {
        return ['is_school_day' => false, 'label' => 'Date is in the future.', 'reason' => 'future'];
    }
    return ['is_school_day' => true, 'label' => 'School day', 'reason' => 'ok'];
}

function att_reason_codes(bool $includeSensitive = true): array {
    try {
        $sql = 'SELECT * FROM attendance_reasons WHERE is_active = 1';
        if (!$includeSensitive) $sql .= ' AND is_sensitive = 0';
        return db_query($sql . ' ORDER BY sort_order, label')->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_reason_codes failed: ' . $e->getMessage());
        return [];
    }
}

function att_reason_is_sensitive(string $code): bool {
    try {
        $row = db_query('SELECT is_sensitive FROM attendance_reasons WHERE code = ? LIMIT 1', [$code])->fetch();
        return $row ? (int) $row['is_sensitive'] === 1 : false;
    } catch (Throwable $e) {
        return false;
    }
}

function att_status_label(string $status): string {
    $labels = [
        'present' => 'Present',
        'absent' => 'Absent',
        'late' => 'Late',
        'left_early' => 'Left early',
        'excused' => 'Excused',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function att_reason_label(?string $code, ?string $detail, bool $canViewSensitive): string {
    if (!$code) return '';
    if (att_reason_is_sensitive($code) && !$canViewSensitive) return 'Confidential';
    $label = '';
    try {
        $row = db_query('SELECT label FROM attendance_reasons WHERE code = ? LIMIT 1', [$code])->fetch();
        $label = $row ? $row['label'] : $code;
    } catch (Throwable $e) { $label = $code; }
    if ($detail !== null && $detail !== '') return $label . ' — ' . $detail;
    return $label;
}

/** Academic-year registry (introduced in Phase 1). Rows exist for every year in use. */
function att_academic_years(): array {
    try {
        return db_query('SELECT year, label, status, opened_on, closed_on FROM academic_years ORDER BY year DESC')->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_academic_years failed: ' . $e->getMessage());
        return [];
    }
}

/** True when the given academic year is open for changes (missing rows count as open). */
function att_year_is_open(int $year): bool {
    try {
        $row = db_query('SELECT status FROM academic_years WHERE year = ? LIMIT 1', [$year])->fetch();
        return !$row || $row['status'] === 'open';
    } catch (Throwable $e) {
        khs_log('attendance', 'att_year_is_open failed: ' . $e->getMessage());
        return true;
    }
}

function att_year_label(int $year): string {
    try {
        $row = db_query('SELECT label, status FROM academic_years WHERE year = ? LIMIT 1', [$year])->fetch();
        return $row ? (($row['label'] ?: (string) $year) . ($row['status'] === 'closed' ? ' (closed)' : '')) : (string) $year;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_year_label failed: ' . $e->getMessage());
        return (string) $year;
    }
}

/**
 * Class teacher recorded for a specific term/year period (historical fact).
 * Unlike att_class_teacher_id (which is year-agnostic by design), this returns
 * the exact assignment row stored for that class + term + year, if any.
 */
function att_class_teacher_for_period(string $class, int $term, int $year): ?array {
    try {
        $row = db_query(
            'SELECT ct.teacher_id, u.full_name
             FROM attendance_class_teachers ct
             JOIN users u ON u.id = ct.teacher_id AND u.is_active = 1
             WHERE ct.class_label = ? AND ct.term = ? AND ct.year = ? AND ct.revoked_at IS NULL
             ORDER BY ct.id DESC LIMIT 1',
            [$class, $term, $year]
        )->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_class_teacher_for_period failed: ' . $e->getMessage());
        return null;
    }
}

/** All enrollment rows of one student, newest first, with the class teacher for that period. */
function att_student_history_rows(int $studentId): array {
    try {
        $rows = db_query(
            'SELECT e.*, s.full_name, s.admission_no, s.upi, s.gender, s.date_of_birth
             FROM attendance_enrollments e
             JOIN attendance_students s ON s.id = e.student_id
             WHERE e.student_id = ?
             ORDER BY e.year DESC, e.term DESC, e.id DESC',
            [$studentId]
        )->fetchAll();
        foreach ($rows as &$r) {
            $t = att_class_teacher_for_period($r['class_label'], (int) $r['term'], (int) $r['year']);
            $r['teacher_name'] = $t ? $t['full_name'] : null;
            $r['teacher_id'] = $t ? (int) $t['teacher_id'] : null;
        }
        return $rows;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_student_history_rows failed: ' . $e->getMessage());
        return [];
    }
}

/** Attendance statistics for one student across one academic year. */
function att_student_year_stats(int $studentId, int $year): array {
    $out = ['marked' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'left_early' => 0, 'excused' => 0, 'pct' => null];
    try {
        $r = db_query(
            'SELECT COUNT(*) AS marked,
                    SUM(status = "present") AS present,
                    SUM(status = "absent") AS absent,
                    SUM(status = "late") AS late,
                    SUM(status = "left_early") AS left_early,
                    SUM(status = "excused") AS excused
             FROM attendance_records WHERE student_id = ? AND year = ?',
            [$studentId, $year]
        )->fetch();
        if ($r) {
            foreach (['marked', 'present', 'absent', 'late', 'left_early', 'excused'] as $k) {
                $out[$k] = (int) ($r[$k] ?? 0);
            }
            $out['pct'] = $out['marked'] > 0 ? round(($out['present'] + $out['excused']) * 100 / $out['marked'], 1) : null;
        }
    } catch (Throwable $e) {
        khs_log('attendance', 'att_student_year_stats failed: ' . $e->getMessage());
    }
    return $out;
}

/** Classes a teacher is class teacher of, for one academic year (exact-year rows). */
function att_teacher_assignments(int $teacherId, int $year): array {
    try {
        return db_query(
            'SELECT class_label, term, year FROM attendance_class_teachers
             WHERE teacher_id = ? AND year = ? AND revoked_at IS NULL ORDER BY class_label',
            [$teacherId, $year]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_teacher_assignments failed: ' . $e->getMessage());
        return [];
    }
}

/** The academic year of the assignment row that currently gives this teacher the class. */
function att_class_teacher_assignment_year(int $teacherId, string $class): ?int {
    try {
        $row = db_query(
            'SELECT year FROM attendance_class_teachers
             WHERE teacher_id = ? AND class_label = ? AND revoked_at IS NULL
             ORDER BY id DESC LIMIT 1',
            [$teacherId, $class]
        )->fetch();
        return $row ? (int) $row['year'] : null;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_class_teacher_assignment_year failed: ' . $e->getMessage());
        return null;
    }
}