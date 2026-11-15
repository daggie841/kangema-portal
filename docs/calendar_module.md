# School Calendar Management System

Release 1 of the academic calendar: year/term setup, category-aware activity submission,
manager approval and publishing, a public month calendar with PDF export, and a passwordless
parent portal with child-specific restricted events.

## Scope (Release 1)

- Admin management of academic years, terms (including mid-term breaks) and event categories.
- Staff submission of single-day and multi-day activities; every activity belongs to an
  academic year and term.
- Manager review workflow: submit, approve, publish, unpublish, reject, postpone/reschedule,
  cancel, restore.
- Public calendar (current year/term, month grid, selected-day list, upcoming activities,
  category filter, search, month navigation, PDF download, responsive).
- Parent portal: admission number + registered guardian contact verification, email OTP,
  one account linked to multiple children, child switching.
- Server-side parent visibility: verified parents see published public activities plus
  parent-restricted activities that target their child's class or the child directly.
- Full change history, portal + email notifications, and PDF attachments.

SMS reminders, acknowledgements and advanced reporting are deferred to Release 2. The OTP
delivery helper is written so an SMS channel can be added without changing the flow.

## Roles

| Capability | Teacher / authorised staff | Academic manager / super admin |
| --- | --- | --- |
| Create activity | Yes (own) | Yes |
| Edit activity | Own `draft` / `rejected` only | Any activity |
| Submit for review | Yes (own) | Yes |
| Approve / publish / reject | No | Yes |
| Postpone / reschedule / cancel / restore | No | Yes |
| Manage years, terms, categories | No | Yes |
| Manage guardian contacts | No | Yes |
| View approval queue | No | Yes |

`cal_is_manager()`, `cal_can_submit()`, `cal_can_edit_event()` and
`cal_can_view_admin_event()` in `includes/calendar.php` centralise these checks, and every
admin calendar page additionally calls `require_role([...])`.

## Data model (see `database/migration_calendar_release1.sql`)

The migration is additive and reuses the existing academic records.

- `attendance_terms` — shared academic term record; gained `midterm_starts_on` and
  `midterm_ends_on` for term-break display.
- `student_guardians` — guardian name, relationship, phone and email per student. The email is
  what a parent account is verified against.
- `parent_accounts` — separate audience from staff `users`; email is unique, `is_active` gated,
  and sign-in is passwordless (the stored `password_hash` is an unused random value).
- `parent_students` — parent ⇄ student links, unique per pair, with `verified_at`. One account
  may hold several children.
- `calendar_event_categories` — name, slug, colour, `notify_parents`, sort order, active flag.
  Eleven categories are seeded (Academic, Examinations, Parents' Meetings, Sports & Athletics,
  Educational Trips, School Ceremonies, Cultural & Drama, Student Orientation, Holidays &
  Breaks, General Announcements, Staff Activities).
- `calendar_events` — year, term, category, title/slug, description, start/end date and time,
  `all_day`, venue, `audience_scope` (`school`/`classes`/`students`), `visibility`
  (`public`/`parents`), instructions, department, `notify_parents`, workflow `status`,
  actor/timestamp columns and rejection/cancellation reasons.
- `calendar_event_targets` — class labels or individual students for restricted activities.
- `calendar_event_updates` — append-only change log (created, edited, status change, postponed,
  rescheduled, cancelled, restored) with old/new values, reason and details.
- `calendar_event_attachments` — PDF metadata; files live under `uploads/calendar/`.
- `calendar_notifications` — per-parent, per-channel (`portal`/`email`) delivery rows with
  `kind` and `status`.

Activity statuses: `draft → pending → approved → published`, plus `rejected`, `postponed` and
`cancelled`. Visibility rule: an activity is public only when it has `published_at` and its
status is `published`, `postponed` or `cancelled` (`cal_event_is_published()`). Draft, pending,
approved-but-unpublished, rejected and unpublished parent-only activities never appear publicly.

## Workflow

1. A teacher creates an activity (initially `draft`) and submits it, moving it to `pending`.
   A rejected activity can be edited and resubmitted; resubmission clears the stored rejection
   fields.
2. A manager reviews the approval queue and can approve (`approved`) or reject with a reason
   (`rejected`). The reason is stored on the event and in `calendar_event_updates`.
3. A manager publishes (`published`, stamps `published_at` and `published_by`). Publication is
   explicit — approval alone does not make an activity public.
4. Published activities can be postponed/rescheduled (dates move, status `postponed`, previous
   dates recorded), cancelled (reason recorded, status `cancelled`) or restored to `published`.
   Postponed and cancelled activities stay visible once published, with status badges.
5. Every change writes a `calendar_event_updates` row; details are never silently overwritten.
   Previous dates and reasons are shown to managers and parents but never on public pages.

## Parent access

- **Activation**: a parent supplies the child's admission number and a registered guardian
  contact. `parent_find_guardian_match()` matches both; admission number alone is never enough.
  The response is generic so it does not disclose whether a student exists.
- **Sign-in**: an existing account requests a one-time code by email. Unknown or inactive
  emails get the same generic response.
- **OTP**: codes are stored hashed in the session with a 10-minute lifetime, five attempts and a
  45-second resend throttle. On success the account is activated (`activate`), signed in
  (`login`), or a child is linked (`link`).
- **Multiple children**: `parent_children()` returns the linked children; the active child is
  kept in the session and switchable from the portal navigation.
- **Restricted events**: `cal_parent_can_view_event()` grants access to published public
  activities and to `parents`-visibility activities whose targets match the child's current
  class or the child directly. Class resolution uses the current term with a latest-enrolment
  fallback. The parent-entered class is never trusted.
- **Privacy**: public pages expose no student-specific data; parent pages only ever show the
  signed-in parent's own children.

## Notifications

`cal_notify_event()` selects the targeted parents (all active parents for school-wide public
activities, or only parents of matching children for restricted ones) and writes portal and
email rows. Delivery is suppressed unless **both** the event's `notify_parents` and the
category's `notify_parents` are enabled. Each channel is wrapped in its own error handling, so
a mail failure is logged and recorded on the notification row without blocking publication.

## Files

- `admin/calendar/index.php` — module dashboard.
- `admin/calendar/terms.php` — academic years / terms and mid-term breaks.
- `admin/calendar/categories.php` — event categories and notification flags.
- `admin/calendar/events.php` — activity list and filters.
- `admin/calendar/event_edit.php` — create/edit, targeting, attachments, workflow intents.
- `admin/calendar/event_view.php` — activity detail, history and workflow actions.
- `admin/calendar/approvals.php` — manager review queue.
- `admin/calendar/action.php` — approve / publish / unpublish / reject / postpone / cancel /
  restore endpoint.
- `admin/calendar/guardians.php` — guardian contacts used for parent verification.
- `admin/calendar/download.php` — authenticated attachment download.
- `includes/calendar.php` — calendar domain helpers (terms, categories, permissions, targets,
  visibility, history, attachments, notifications).
- `includes/parent_auth.php` — parent sessions, guardian matching, OTP, child linking,
  visibility and notification helpers.
- `includes/calendar_pdf.php` — dependency-free core-font PDF writer.
- `includes/parent_nav.php` — parent portal sub-navigation and child switcher.
- `pages/calendar.php` — public month calendar, filters, search and day list.
- `pages/calendar_event.php` — public activity detail.
- `pages/calendar_pdf.php` — public term calendar PDF.
- `pages/calendar_notice.php` — attachment access for public activities.
- `parent/login.php`, `activate.php`, `verify.php`, `logout.php` — parent authentication.
- `parent/index.php`, `calendar.php`, `event.php`, `notifications.php`, `link_child.php`,
  `download.php` — parent portal pages.
- `database/migration_calendar_release1.sql` — schema and category seeds.
- `uploads/calendar/.htaccess` — denies direct web access to attachment files.

## Security review

- Every admin page enforces a role and re-checks event-level rights; managers only for the
  workflow and configuration pages.
- Parent pages require a live parent session; restricted events are re-checked server-side on
  every request, including attachments.
- All database access is parameterised (`db_query`); output is escaped with `e()`; every POST
  calls `require_csrf()`.
- OTPs are stored hashed with TTL, attempt limits and resend throttling; activation, sign-in
  and linking all return generic messages to avoid account/student enumeration.
- Attachments are PDF-only, stored outside direct execution, and streamed through PHP download
  scripts that re-check visibility.
- Public pages never render student names, parent-restricted instructions, rejection reasons or
  change history.
- Changes are always appended to `calendar_event_updates`; nothing is silently overwritten.
- All test accounts, activities, guardians, links, notifications and attachments created during
  development were removed; the module was exercised end-to-end as teacher, manager and parent.
