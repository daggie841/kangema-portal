<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/calendar.php';
require_role(['teacher', 'academic_manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/calendar/events.php');
}
require_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$returnTo = (string) ($_POST['return'] ?? '');
$reason = trim((string) ($_POST['reason'] ?? ''));
$event = cal_event($id);

if (!$event) {
    flash_set('error', 'That activity could not be found.');
    redirect('/admin/calendar/events.php');
}

$back = '/admin/calendar/event_view.php?id=' . $id;
if ($returnTo === 'approvals') {
    $back = '/admin/calendar/approvals.php';
}

$managerActions = ['approve', 'publish', 'reject', 'postpone', 'reschedule', 'cancel', 'unpublish', 'restore'];
if (in_array($action, $managerActions, true) && !cal_is_manager()) {
    flash_set('error', 'Only the Academic Manager can perform that action.');
    redirect($back);
}

try {
    $old = $event;
    $new = $event;
    $kind = '';
    $message = '';
    $type = 'status_change';
    $details = '';

    switch ($action) {
        case 'submit':
            if (!in_array($old['status'], ['draft', 'rejected'], true)) {
                throw new RuntimeException('Only a draft or rejected activity can be submitted.');
            }
            if (!cal_can_view_admin_event($old)) {
                throw new RuntimeException('You cannot submit this activity.');
            }
            $new['status'] = 'pending';
            db_query('UPDATE calendar_events SET status = ?, submitted_at = NOW(), rejection_reason = NULL, rejected_by = NULL, rejected_at = NULL WHERE id = ?', ['pending', $id]);
            $message = 'Activity submitted for approval.';
            break;

        case 'approve':
            if (!in_array($old['status'], ['pending'], true)) {
                throw new RuntimeException('Only a pending activity can be approved.');
            }
            $new['status'] = 'approved';
            db_query('UPDATE calendar_events SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?', ['approved', current_user()['id'] ?? null, $id]);
            $message = 'Activity approved. It is not visible to the public until it is published.';
            break;

        case 'publish':
            if (!in_array($old['status'], ['pending', 'approved'], true)) {
                throw new RuntimeException('Only a pending or approved activity can be published.');
            }
            $new['status'] = 'published';
            db_query(
                'UPDATE calendar_events SET status = ?, approved_by = COALESCE(approved_by, ?), approved_at = COALESCE(approved_at, NOW()), published_by = ?, published_at = NOW() WHERE id = ?',
                ['published', current_user()['id'] ?? null, current_user()['id'] ?? null, $id]
            );
            $kind = 'published';
            $message = 'Activity published to the school calendar.';
            break;

        case 'unpublish':
            if ($old['status'] !== 'published') {
                throw new RuntimeException('Only a published activity can be taken down.');
            }
            if ($reason === '') {
                throw new RuntimeException('Give a reason for taking this activity down.');
            }
            $new['status'] = 'approved';
            db_query('UPDATE calendar_events SET status = ? WHERE id = ?', ['approved', $id]);
            $reason = 'Taken down from public view: ' . $reason;
            $message = 'Activity removed from public view. It is kept as approved.';
            break;

        case 'reject':
            if (!in_array($old['status'], ['pending', 'approved'], true)) {
                throw new RuntimeException('Only a pending or approved activity can be rejected.');
            }
            if ($reason === '') {
                throw new RuntimeException('Give a reason for rejecting this activity.');
            }
            $new['status'] = 'rejected';
            db_query(
                'UPDATE calendar_events SET status = ?, rejected_by = ?, rejected_at = NOW(), rejection_reason = ? WHERE id = ?',
                ['rejected', current_user()['id'] ?? null, mb_substr($reason, 0, 500), $id]
            );
            $message = 'Activity rejected. The organiser has been told why.';
            break;

        case 'postpone':
        case 'reschedule':
            if (!in_array($old['status'], ['approved', 'published', 'postponed'], true)) {
                throw new RuntimeException('Only an approved or published activity can be moved.');
            }
            $newStart = (string) ($_POST['start_date'] ?? '');
            $newEnd = (string) ($_POST['end_date'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newStart)) {
                throw new RuntimeException('Enter the new start date.');
            }
            if ($newEnd !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newEnd)) {
                throw new RuntimeException('Enter the new end date, or leave it blank.');
            }
            if ($newEnd !== '' && $newEnd < $newStart) {
                throw new RuntimeException('The new end date cannot be before the new start date.');
            }
            if ($reason === '') {
                throw new RuntimeException('Give a reason for moving this activity.');
            }
            if ($newStart === $old['start_date'] && ($newEnd !== '' ? $newEnd : null) === ($old['end_date'] ?? null)) {
                throw new RuntimeException('The new dates are the same as the current dates.');
            }
            $newStatus = $action === 'postpone' ? 'postponed' : 'published';
            if ($newStatus === 'published' && empty($old['published_at'])) {
                $newStatus = 'approved';
            }
            $new['start_date'] = $newStart;
            $new['end_date'] = $newEnd !== '' ? $newEnd : null;
            $new['status'] = $newStatus;
            db_query('UPDATE calendar_events SET start_date = ?, end_date = ?, status = ? WHERE id = ?', [$newStart, $newEnd !== '' ? $newEnd : null, $newStatus, $id]);
            $type = $action === 'postpone' ? 'postponed' : 'rescheduled';
            $details = 'Previous date: ' . cal_event_when($old);
            $kind = $action === 'postpone' ? 'postponed' : 'updated';
            $message = $action === 'postpone' ? 'Activity postponed and affected parents notified.' : 'Activity dates updated.';
            break;

        case 'cancel':
            if (!in_array($old['status'], ['approved', 'published', 'postponed'], true)) {
                throw new RuntimeException('Only an approved or published activity can be cancelled.');
            }
            if ($reason === '') {
                throw new RuntimeException('Give a reason for cancelling this activity.');
            }
            $new['status'] = 'cancelled';
            db_query(
                'UPDATE calendar_events SET status = ?, cancelled_by = ?, cancelled_at = NOW(), cancellation_reason = ? WHERE id = ?',
                ['cancelled', current_user()['id'] ?? null, mb_substr($reason, 0, 500), $id]
            );
            $kind = 'cancelled';
            $message = 'Activity cancelled. Affected parents have been notified.';
            break;

        case 'restore':
            if (!in_array($old['status'], ['cancelled', 'postponed'], true)) {
                throw new RuntimeException('Only a cancelled or postponed activity can be restored.');
            }
            $new['status'] = empty($old['published_at']) ? 'approved' : 'published';
            db_query('UPDATE calendar_events SET status = ?, cancelled_by = NULL, cancelled_at = NULL, cancellation_reason = NULL WHERE id = ?', [$new['status'], $id]);
            $kind = 'updated';
            $reason = 'Activity restored';
            $message = 'Activity restored.';
            break;

        default:
            throw new RuntimeException('Unknown action.');
    }

    $fresh = cal_event($id) ?: $new;
    if ($message !== '' || $action !== 'submit') {
        cal_record_update($id, $type, $old, $fresh, $reason, $details);
    }
    audit($action, 'calendar_event', $id, ucfirst($action) . ' calendar activity: ' . $old['title']);

    if ($kind !== '') {
        // Notifications must never stop the workflow if email fails.
        try {
            cal_notify_event($fresh, $kind);
        } catch (Throwable $e) {
            khs_log('calendar', 'Notification failed for event ' . $id . ': ' . $e->getMessage());
        }
    }

    flash_set('success', $message !== '' ? $message : 'Activity updated.');
} catch (RuntimeException $e) {
    flash_set('error', $e->getMessage());
} catch (Throwable $e) {
    khs_log('calendar', 'Workflow action failed: ' . $e->getMessage());
    flash_set('error', 'That action could not be completed. The error has been logged.');
}

redirect($back);
