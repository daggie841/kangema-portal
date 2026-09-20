<?php

function att_threshold(): int {
    $v = setting('att_absences_threshold', '3');
    return max(1, min(20, (int) $v));
}

function att_sessions_count(): int {
    $v = setting('att_sessions', '1');
    return max(1, min(4, (int) $v));
}

function att_sessions(): array {
    $n = att_sessions_count();
    if ($n <= 1) return ['FULL'];
    $map = ['FULL' => 'Full day', 'AM' => 'Morning', 'PM' => 'Afternoon', 'EVE' => 'Evening'];
    return array_slice(array_keys($map), 0, $n, true);
}

function att_notice_insert(int $studentId, string $class, int $term, int $year, string $date, string $type, ?string $reasonCode = null, ?string $detail = null, ?string $runEnd = null): void {
    try {
        db_query(
            'INSERT IGNORE INTO attendance_notices (student_id, class_label, term, year, notice_date, notice_type, reason_code, run_end_date, detail)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$studentId, $class, $term, $year, $date, $type, $reasonCode, $runEnd, $detail]
        );
    } catch (Throwable $e) {
        khs_log('attendance', 'att_notice_insert failed: ' . $e->getMessage());
    }
}

function att_absenteeism_alerts(string $class, int $term, int $year, int $uid): void {
    $threshold = att_threshold();
    $now = date('Y-m-d');
    try {
        $rows = db_query(
            'SELECT student_id, attendance_date,
                    CASE WHEN status = "absent" THEN 1 ELSE 0 END AS absent_flag
             FROM attendance_records
             WHERE class_label = ? AND term = ? AND year = ? AND attendance_date <= ?
             ORDER BY student_id, attendance_date',
            [$class, $term, $year, $now]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('attendance', 'att_absenteeism_alerts failed: ' . $e->getMessage());
        return;
    }
    $runs = [];
    foreach ($rows as $r) {
        $sid = (int) $r['student_id'];
        if ((int) $r['absent_flag'] === 0) { $runs[$sid] = ['start' => null, 'len' => 0]; continue; }
        if (isset($runs[$sid]) && $runs[$sid]['len'] > 0 && isset($runs[$sid]['run_date']) && $runs[$sid]['last'] === $r['attendance_date']) { continue; }
        if (!isset($runs[$sid]) || $runs[$sid]['start'] === null) {
            $runs[$sid] = ['start' => $r['attendance_date'], 'len' => 1, 'last' => $r['attendance_date']];
        } elseif ($runs[$sid]['last'] === date('Y-m-d', strtotime($r['attendance_date'] . ' -1 day'))) {
            $runs[$sid]['len'] += 1; $runs[$sid]['last'] = $r['attendance_date'];
        } else {
            $runs[$sid] = ['start' => $r['attendance_date'], 'len' => 1, 'last' => $r['attendance_date']];
        }
        if ($runs[$sid]['len'] === $threshold) {
            att_notice_insert($sid, $class, $term, $year, $runs[$sid]['last'], 'chronic', null, $threshold . ' consecutive absences (alerted by user ' . $uid . ')', $runs[$sid]['last']);
        }
    }
}

function att_notify_parent_absences(string $class, int $term, int $year, array $absentStudents): void {
    foreach ($absentStudents as $sid => $info) {
        att_notice_insert($sid, $class, $term, $year, $info['date'], 'parent_absent', $info['reason_code'], $info['reason_detail'] ?? null);
    }
}

function att_term_summary(string $class, int $term, int $year, ?string $from = null, ?string $to = null): array {
    $from = $from ?? ($term === 1 ? $year . '-01-01' : ($term === 2 ? $year . '-05-01' : $year . '-09-01'));
    $to = $to ?? date('Y-m-d');
    try {
        $rows = db_query(
            'SELECT student_id, s.full_name,
                    SUM(status = "present") AS present,
                    SUM(status = "absent") AS absent,
                    SUM(status = "late") AS late,
                    SUM(status = "left_early") AS left_early,
                    SUM(status = "excused") AS excused,
                    COUNT(*) AS marked
             FROM attendance_records r
             JOIN attendance_students s ON s.id = r.student_id
             WHERE r.class_label = ? AND r.term = ? AND r.year = ?
             AND r.attendance_date BETWEEN ? AND ?
             GROUP BY r.student_id, s.full_name
             ORDER BY s.full_name',
            [$class, $term, $year, $from, $to]
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $r['present'] = (int) $r['present'];
            $r['absent'] = (int) $r['absent'];
            $r['late'] = (int) $r['late'];
            $r['left_early'] = (int) $r['left_early'];
            $r['excused'] = (int) $r['excused'];
            $r['marked'] = (int) $r['marked'];
            $r['attendance_pct'] = $r['marked'] > 0 ? round(($r['present'] + $r['excused']) * 100 / $r['marked'], 1) : null;
            $out[] = $r;
        }
        return $out;
    } catch (Throwable $e) {
        khs_log('attendance', 'att_term_summary failed: ' . $e->getMessage());
        return [];
    }
}

function att_week_grid(string $class, int $term, int $year, string $monday): array {
    $days = [];
    for ($i = 0; $i < 5; $i++) {
        $days[] = date('Y-m-d', strtotime($monday . ' +' . $i . ' day'));
    }
    $students = att_active_enrollments($class, $term, $year, $days[4]);
    $grid = [];
    try {
        $placeholder = implode(',', array_map(fn($d) => '?', $days));
        $records = db_query(
            "SELECT student_id, attendance_date, status FROM attendance_records
             WHERE class_label = ? AND term = ? AND year = ? AND attendance_date IN ($placeholder)",
            array_merge([$class, $term, $year], $days)
        )->fetchAll();
    } catch (Throwable $e) {
        $records = [];
    }
    $map = [];
    foreach ($records as $r) $map[(int) $r['student_id'] . '|' . $r['attendance_date']] = $r['status'];
    foreach ($students as $s) {
        $row = ['student_id' => $s['student_id'], 'full_name' => $s['full_name'], 'cells' => [], 'absent_days' => []];
        foreach ($days as $d) {
            $cell = $map[$s['student_id'] . '|' . $d] ?? null;
            $row['cells'][] = $cell;
            if ($cell === 'absent') $row['absent_days'][] = $d;
        }
        $grid[] = $row;
    }
    return ['days' => $days, 'rows' => $grid];
}

function att_import_csv(string $class, int $term, int $year, int $uid): int|array {
    if (empty($_FILES['roster_csv']['tmp_name'])) return ['No file was uploaded.'];
    $tmp = $_FILES['roster_csv']['tmp_name'];
    $handle = fopen($tmp, 'r');
    if (!$handle) return ['Could not read the uploaded file.'];
    $errors = [];
    $added = 0;
    $parse = att_parse_class($class);
    $first = true;
    while (($cols = fgetcsv($handle)) !== false) {
        if ($cols === [null]) continue;
        $name = trim((string) ($cols[0] ?? ''));
        if ($name === '') continue;
        if ($first && preg_match('/^(name|full_name|student)$/i', $name)) { $first = false; continue; }
        $first = false;
        if (mb_strlen($name) > 120) { $errors[] = 'A name in the file is too long and was skipped.'; continue; }
        $admission = trim((string) ($cols[1] ?? '')) ?: null;
        $upi = trim((string) ($cols[2] ?? '')) ?: null;
        $gender = in_array(strtolower(trim((string) ($cols[3] ?? ''))), ['male', 'female', 'other'], true) ? strtolower(trim((string) $cols[3])) : 'other';
        $dob = trim((string) ($cols[4] ?? '')) ?: null;
        $enrolledOn = trim((string) ($cols[5] ?? '')) ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $enrolledOn)) $enrolledOn = date('Y-m-d');
        if ($dob !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $dob = null;

        $sid = 0;
        try {
            if ($admission !== null && $admission !== '') {
                $row = db_query('SELECT id FROM attendance_students WHERE admission_no = ? LIMIT 1', [$admission])->fetch();
                if ($row) $sid = (int) $row['id'];
            }
            if (!$sid && $upi !== null && $upi !== '') {
                $row = db_query('SELECT id FROM attendance_students WHERE upi = ? LIMIT 1', [$upi])->fetch();
                if ($row) $sid = (int) $row['id'];
            }
            if (!$sid) {
                $row = db_query('SELECT id FROM attendance_students WHERE full_name = ? LIMIT 1', [$name])->fetch();
                if ($row) $sid = (int) $row['id'];
            }
            if (!$sid) {
                db_query(
                    'INSERT INTO attendance_students (full_name, admission_no, upi, gender, date_of_birth, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                    [$name, $admission, $upi, $gender, $dob, $uid]
                );
                $sid = (int) db()->lastInsertId();
            }
            $existing = att_enrollment($sid, $class, $term, $year);
            if ($existing) continue;
            db_query(
                'INSERT INTO attendance_enrollments (student_id, class_label, form, stream, term, year, enrolled_on, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?)',
                [$sid, $class, $parse['form'] ?: 0, $parse['stream'], $term, $year, $enrolledOn, $uid]
            );
            $added++;
        } catch (Throwable $e) {
            khs_log('attendance', 'CSV import row failed for ' . $name . ': ' . $e->getMessage());
            $errors[] = 'Could not import &quot;' . $name . '&quot; — it may be a duplicate with conflicting details.';
        }
    }
    fclose($handle);
    if ($errors) return $errors;
    audit('create', 'attendance_enrollment', $parse['form'] ?: 0, 'CSV roster import: ' . $added . ' student(s) added to ' . $class);
    return $added;
}