<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/calendar.php';
require_once __DIR__ . '/../includes/calendar_pdf.php';

$year = (int) ($_GET['year'] ?? 0);
$termNo = (int) ($_GET['term'] ?? 0);
$current = cal_current_term();
if ($year <= 0 || $termNo <= 0) {
    $year = (int) $current['year'];
    $termNo = (int) $current['term'];
}
$term = cal_term($termNo, $year);
if (!$term) {
    $term = $current;
    $year = (int) $term['year'];
    $termNo = (int) $term['term'];
}
$categoryId = (int) ($_GET['category'] ?? 0);

$where = [
    "e.status IN ('published','postponed','cancelled')",
    "e.visibility = 'public'",
    'e.year = ?',
    'e.term = ?',
];
$params = [$year, $termNo];
if ($categoryId > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryId;
}
try {
    $events = db_query(
        "SELECT e.*, c.name AS category_name, c.color AS category_color
         FROM calendar_events e
         LEFT JOIN calendar_event_categories c ON c.id = e.category_id
         WHERE " . implode(' AND ', $where) . '
         ORDER BY e.start_date ASC, e.start_time ASC, e.id ASC',
        $params
    )->fetchAll();
} catch (Throwable $e) {
    khs_log('calendar', 'PDF event query failed: ' . $e->getMessage());
    $events = [];
}

$school = setting('school_name', APP_NAME);
$termLabel = cal_term_label($termNo, $year);
$doc = new CalPdfDoc($school . ' - ' . $termLabel);
$doc->text(18, $school, true);
$doc->text(13, 'School Calendar of Activities', true);
$doc->text(10, $termLabel . '  |  ' . format_date($term['starts_on'], 'd M Y') . ' to ' . format_date($term['ends_on'], 'd M Y'));
if (!empty($term['midterm_starts_on'])) {
    $doc->text(9.5, 'Midterm break: ' . format_date($term['midterm_starts_on'], 'd M Y') . ' to ' . format_date($term['midterm_ends_on'], 'd M Y'));
}
$doc->space(4);

$lastMonth = '';
$count = 0;
if (!$events) {
    $doc->paragraph('No public activities have been published for this term yet.', 10);
} else {
    foreach ($events as $ev) {
        $monthKey = date('F Y', strtotime($ev['start_date']));
        if ($monthKey !== $lastMonth) {
            $doc->ensureSpace(60);
            $doc->band(20, '0B4A3A', strtoupper($monthKey));
            $lastMonth = $monthKey;
        }
        $doc->ensureSpace(54);

        $dateText = format_date($ev['start_date'], 'D, d M Y');
        $end = $ev['end_date'] ?? '';
        if ($end && $end !== $ev['start_date']) {
            $dateText .= ' to ' . format_date($end, 'D, d M Y');
        }
        if (empty($ev['all_day']) && !empty($ev['start_time'])) {
            $dateText .= '  |  ' . date('g:i A', strtotime($ev['start_time']));
            if (!empty($ev['end_time'])) {
                $dateText .= ' - ' . date('g:i A', strtotime($ev['end_time']));
            }
        } else {
            $dateText .= '  |  All day';
        }
        $doc->text(9, $dateText, true);

        $title = $ev['title'];
        if ($ev['status'] === 'postponed') {
            $title .= '  [POSTPONED]';
        } elseif ($ev['status'] === 'cancelled') {
            $title .= '  [CANCELLED]';
        }
        $doc->paragraph($title, 11, true, 78);

        $meta = [];
        if (!empty($ev['venue'])) {
            $meta[] = 'Venue: ' . $ev['venue'];
        }
        if (!empty($ev['category_name'])) {
            $meta[] = 'Category: ' . $ev['category_name'];
        }
        if (!empty($ev['department'])) {
            $meta[] = 'Organiser: ' . $ev['department'];
        }
        if ($meta) {
            $doc->paragraph(implode('   |   ', $meta), 8.5, false, 105);
        }
        if (!empty($ev['description'])) {
            $desc = trim(preg_replace('/\s+/', ' ', $ev['description']));
            if (mb_strlen($desc) > 420) {
                $desc = mb_substr($desc, 0, 417) . '...';
            }
            $doc->paragraph($desc, 9, false, 100);
        }
        $doc->rule();
        $count++;
    }
}

$doc->space(6);
$doc->paragraph($count . ' public ' . ($count === 1 ? 'activity' : 'activities') . ' listed. Postponed and cancelled activities remain on the calendar and are clearly marked.', 8.5, false, 110);
$doc->paragraph('This calendar shows public activities only. Activities for particular classes or students are available to signed-in parents in the parent portal. Check the online calendar for the latest changes before making commitments.', 8, false, 115);

$pdf = $doc->output();
$filename = 'kangema-calendar-term-' . $termNo . '-' . $year . '.pdf';

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, max-age=0, must-revalidate');
header('X-Content-Type-Options: nosniff');
echo $pdf;
exit;
