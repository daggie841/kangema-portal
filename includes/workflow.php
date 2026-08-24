<?php
/**
 * includes/workflow.php
 * Shared status-pipeline engine for every tracked workflow
 * (roadmap section 6). Each entity declares its legal transitions in
 * one place; wf_transition() enforces them inside a database
 * transaction, records the change in workflow_events and writes an
 * audit entry. Illegal transitions never touch the row.
 */

const WF_FLOWS = [
    'enquiry' => [
        'table' => 'enquiries',
        'label' => 'Admissions Enquiry',
        'transitions' => [
            'new'          => ['under_review'],
            'under_review' => ['responded'],
            'responded'    => ['closed'],
            'closed'       => [],
        ],
        'set_on' => [],
    ],
    'feedback' => [
        'table' => 'feedback_submissions',
        'label' => 'Feedback / Complaint',
        'transitions' => [
            'submitted'     => ['assigned'],
            'assigned'      => ['investigating'],
            'investigating' => ['resolved'],
            'resolved'      => ['closed'],
            'closed'        => [],
        ],
        'set_on' => ['resolved' => ['resolved_at' => 'NOW']],
    ],
    'maintenance' => [
        'table' => 'maintenance_reports',
        'label' => 'Maintenance Work Order',
        'transitions' => [
            'reported'    => ['assigned'],
            'assigned'    => ['in_progress'],
            'in_progress' => ['completed'],
            'completed'   => ['verified'],   // work is not done until verified
            'verified'    => [],
        ],
        'set_on' => [
            'completed' => ['completed_at' => 'NOW'],
            'verified'  => ['verified_at'  => 'NOW'],
        ],
    ],
    'document' => [
        'table' => 'documents',
        'label' => 'Document',
        'transitions' => [
            'draft'     => ['reviewed'],
            'reviewed'  => ['approved'],
            'approved'  => ['published'],
            'published' => ['archived'],
            'archived'  => [],
        ],
        'set_on' => ['published' => ['published_at' => 'NOW']],
    ],
    'news' => [
        'table' => 'news',
        'label' => 'News Article',
        'transitions' => [
            'draft'     => ['review', 'approved'], // approval may skip review for trusted publishers
            'review'    => ['approved', 'draft'],
            'approved'  => ['published', 'draft'],
            'published' => ['archived'],
            'archived'  => ['draft'],
        ],
        'set_on' => ['published' => ['published_at' => 'NOW']],
    ],
    'project' => [
        'table' => 'development_projects',
        'label' => 'Development Project',
        'transitions' => [
            'proposed'    => ['approved'],
            'approved'    => ['funded'],
            'funded'      => ['in_progress'],
            'in_progress' => ['completed'],
            'completed'   => [],
        ],
        'set_on' => [],
    ],
];

/** Badge CSS class per status, kept consistent across all modules. */
const WF_BADGES = [
    // intake / attention needed
    'new' => 'badge-warning', 'submitted' => 'badge-warning', 'reported' => 'badge-warning',
    'draft' => 'badge-neutral', 'proposed' => 'badge-warning', 'review' => 'badge-warning',
    // in motion
    'under_review' => 'badge-info', 'assigned' => 'badge-info', 'investigating' => 'badge-info',
    'in_progress' => 'badge-info', 'funded' => 'badge-info', 'reviewed' => 'badge-info',
    'approved' => 'badge-info',
    // waiting on someone
    'responded' => 'badge-success', 'completed' => 'badge-warning', 'resolved' => 'badge-success',
    'published' => 'badge-success',
    // terminal
    'closed' => 'badge-neutral', 'verified' => 'badge-success', 'archived' => 'badge-neutral',
];

/** Human label per status. */
function wf_label(string $status): string {
    return ucwords(str_replace('_', ' ', $status));
}

/** Badge class for a status (falls back to neutral). */
function wf_badge(string $status): string {
    return '<span class="badge ' . (WF_BADGES[$status] ?? 'badge-neutral') . '">' . e(wf_label($status)) . '</span>';
}

/** Legal next statuses from a given one. */
function wf_next(string $entityType, string $currentStatus): array {
    return WF_FLOWS[$entityType]['transitions'][$currentStatus] ?? [];
}

/**
 * Statuses a user may set directly on the article form. Editors can
 * draft and submit for review; approval/publication happens through
 * the review pipeline by content managers and super admins only.
 */
function news_allowed_statuses(): array {
    return has_role(['content_manager', 'super_admin'])
        ? ['draft', 'review', 'approved', 'published', 'archived']
        : ['draft', 'review'];
}

/** Generate a unique public reference code, e.g. KHS-FB-7K2Q9. */
function make_reference_code(string $prefix): string {
    return sprintf('KHS-%s-%s', strtoupper(substr($prefix, 0, 2)), substr(str_shuffle('23456789ABCDEFGHJKMNPQRSTUVWXYZ'), 0, 5));
}

/**
 * Record the creation of a workflow item. Rows are born in their initial
 * status via column defaults; this writes the matching intake event so
 * the history shows the complete lifecycle from submission.
 */
function wf_record_intake(string $entityType, int $id, string $note = ''): bool {
    $flow = WF_FLOWS[$entityType] ?? null;
    if (!$flow) return false;
    $initial = array_key_first($flow['transitions']);
    try {
        db_query(
            'INSERT INTO workflow_events (entity_type, entity_id, from_status, to_status, note, actor_id, ip_address)
             VALUES (?, ?, NULL, ?, ?, ?, ?)',
            [$entityType, $id, $initial,
             $note !== '' ? mb_substr($note, 0, 500) : null,
             current_user()['id'] ?? null,
             $_SERVER['REMOTE_ADDR'] ?? null]
        );
        return true;
    } catch (Throwable $e) {
        khs_log('database', 'wf_record_intake failed: ' . $e->getMessage(), ['entity' => $entityType, 'id' => $id]);
        return false;
    }
}

/**
 * Move a record along its pipeline. Returns true when the transition
 * happened; false when the target status is not legal from the current
 * one (the attempt is logged to security.log) or the row is missing.
 *
 * $extra sets columns recorded alongside the move:
 *   ['resolution_note' => '...', 'assigned_to' => 3]
 */
function wf_transition(string $entityType, int $id, string $toStatus, array $extra = [], string $note = ''): bool {
    $flow = WF_FLOWS[$entityType] ?? null;
    if (!$flow) {
        khs_log('app', "wf_transition called for unknown entity type '$entityType'");
        return false;
    }

    try {
        db()->beginTransaction();

        $row = db_query(
            sprintf('SELECT id, status FROM `%s` WHERE id = ? FOR UPDATE', $flow['table']),
            [$id]
        )->fetch();
        if (!$row) {
            db()->rollBack();
            return false;
        }

        if (!in_array($toStatus, wf_next($entityType, $row['status']), true)) {
            db()->rollBack();
            khs_log('security', 'Illegal workflow transition blocked', [
                'entity' => $entityType, 'id' => $id,
                'from' => $row['status'], 'to' => $toStatus,
                'user' => current_user()['username'] ?? 'public',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]);
            return false;
        }

        // Build the UPDATE: new status + auto timestamps + caller extras.
        $sets = ['status = ?'];
        $params = [$toStatus];
        foreach ($flow['set_on'][$toStatus] ?? [] as $col => $val) {
            $sets[] = "`$col` = " . ($val === 'NOW' ? 'NOW()' : '?');
            if ($val !== 'NOW') $params[] = $val;
        }
        foreach ($extra as $col => $val) {
            if (!preg_match('/^[a-z_]+$/', $col)) continue; // defensive: column names are code-controlled anyway
            $sets[] = "`$col` = ?";
            $params[] = $val;
        }
        $params[] = $id;

        db_query(sprintf('UPDATE `%s` SET %s WHERE id = ?', $flow['table'], implode(', ', $sets)), $params);

        db_query(
            'INSERT INTO workflow_events (entity_type, entity_id, from_status, to_status, note, actor_id, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$entityType, $id, $row['status'], $toStatus,
             $note !== '' ? mb_substr($note, 0, 500) : null,
             current_user()['id'] ?? null,
             $_SERVER['REMOTE_ADDR'] ?? null]
        );

        audit('status_' . str_replace(' ', '_', wf_label($toStatus)), $flow['table'], $id, $note);
        db()->commit();
        return true;

    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        khs_log('database', 'wf_transition failed: ' . $e->getMessage(), ['entity' => $entityType, 'id' => $id]);
        return false;
    }
}

/** Full transition history for one record, newest first. */
function wf_history(string $entityType, int $id): array {
    try {
        return db_query(
            'SELECT w.*, u.full_name AS actor_name FROM workflow_events w
             LEFT JOIN users u ON u.id = w.actor_id
             WHERE w.entity_type = ? AND w.entity_id = ?
             ORDER BY w.created_at DESC, w.id DESC',
            [$entityType, $id]
        )->fetchAll();
    } catch (Throwable $e) {
        khs_log('database', 'wf_history failed: ' . $e->getMessage());
        return [];
    }
}

/** Render the history list used by every admin view page. */
function wf_history_html(array $history): string {
    if (!$history) return '<p class="form-note">No status changes recorded yet.</p>';
    $html = '<div class="wf-history">';
    foreach ($history as $h) {
        $html .= '<div class="wf-history-item">'
            . '<div>' . wf_badge($h['to_status'])
            . ($h['from_status'] ? ' <span class="wf-history-from">from ' . e(wf_label($h['from_status'])) . '</span>' : '')
            . '</div>'
            . ($h['note'] ? '<div class="wf-history-note">' . e($h['note']) . '</div>' : '')
            . '<div class="activity-time">' . e(format_date($h['created_at'], 'd M Y, g:i A'))
            . ($h['actor_name'] ? ' &middot; ' . e($h['actor_name']) : '') . '</div>'
            . '</div>';
    }
    return $html . '</div>';
}
