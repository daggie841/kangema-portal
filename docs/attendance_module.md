# Class Attendance Module

Teacher-side attendance tracking with per-class registers, a soft-delete student lifecycle,
register locking / backdating, delegation with safety rails, and a reporting layer.

## Scope

- Daily register marking (single full-day session in the current build; the schema supports
  AM/PM sessions for a future change).
- Class roster management: add, soft-delete (withdrawn / transferred / expelled), restore,
  per-student transfer, whole-class bulk promotion, CSV import.
- Weekly Mon-Fri grid with per-student pattern highlighting.
- Delegations: a class teacher (or admin) can let a listed subject teacher mark a register.
- Term reports (HTML, print, CSV), chronic-absence alerts, parent-message notices.
- Admin tools: overview dashboard, reason-code manager, school calendar (terms + day overrides).

## Roles

| Role | Registers | Roster | Delegations | Reports | Sensitive reasons |
| --- | --- | --- | --- | --- | --- |
| Class teacher | Edit, incl. locked (with reason) | Manage | Grant/revoke | Own class | Visible |
| Delegated subject teacher | Mark open dates only | Read-excluded | No | Own class | Masked |
| Academic manager | All classes | Manage | Grant/revoke | All | Visible |
| Super admin | All classes (bypass) | Manage | Grant/revoke | All | Visible |

`attendance_teaching_staff` (per class/term/year) is the allow-list of whom a class teacher may
delegate to. A delegated teacher can never edit a locked register, manage the roster, delegate
further, or see sensitive absence reasons. A delegation can be scoped `day` / `week` /
`until_revoked` with optional `valid_until`, and is revocable only by the granter or an admin.

## Data model (see `database/migration_phase13.sql`)

Four separate concerns rather than one wide table:

1. `attendance_students` — person core (name, admission no, UPI, gender, dob).
2. `attendance_enrollments` — one row per student/class/term/year. **History is never
   overwritten.** Leaving a class is a soft delete (`status` + `left_on` + `leave_reason`);
   promotion, transfer and re-enrolment add new rows.
3. `attendance_registers` + `attendance_records` — the day's register with per-student
   status/reason rows.
4. `attendance_delegations` — temporary (date-scoped) marking rights, a complement to class
   teacher duties.
5. `attendance_class_teachers` — class-teacher duties. Assignments **persist across terms and
   years** (term/year are metadata, not lookup keys): a teacher stays class teacher until the
   assignment is revoked (`revoked_at`), reassigned to another teacher (newest non-revoked row
   wins), or the account is deactivated.

Supporting tables: `attendance_terms`, `attendance_day_overrides`, `attendance_reasons`,
`attendance_teaching_staff`, `attendance_notices`.

Design notes:

- **Deliberate denormalisation**: `class_label`, `form`, `term`, `year` are stored on every
  record row so reporting never needs joins across the class roster to answer "how often was
  student X absent?".
- **Locking**: a submitted register has `status='locked'`. Editing it records the editor, time
  and reason, and bumps `edit_count`. Locked registers can only be touched by the class teacher
  or an admin.
- **Backdating**: filling a past date with no submitted register sets `is_backfilled=1` and
  flags `backfilled_by`.
- **Notices** feed the parent-communication channel: one notice per student/type/date
  (`INSERT IGNORE`), generated on absent/late marking and on hitting the chronic-absence
  threshold (`att_absences_threshold`, default 3).

## Calendar rules

`att_school_day_status()` decides if a register may be opened: within the active term's
`starts_on..ends_on`, not a weekend, not in the future, and not overridden. Admins can add
per-date overrides (holidays, exam days, out-of-term sessions).

## Flow

1. Teacher opens **Mark Register**, picks class/term/date (defaults current term, today).
2. Selects status per student ("Mark all present" or a multi-select bulk bar), adds optional
   reasons. Past dates warn they will be recorded as late entries.
3. Submit locks the register. Editing a locked register requires a reason.
4. Absences/lates raise parent notices; consecutive absences at the threshold raise chronic
   alerts. Everything past the first submission is audited.

## Files

- `admin/attendance/index.php` — daily register (mark / re-open for edit).
- `admin/attendance/weekly.php` — Mon-Fri grid.
- `admin/attendance/students.php` — roster, soft-delete/restore, transfer, promote, CSV.
- `admin/attendance/delegations.php` — grant/revoke register access.
- `admin/attendance/report.php` — term report with print + CSV export.
- `admin/attendance/overview.php` — school-wide stats (admins).
- `admin/attendance/reasons.php` — absence reason codes (admins).
- `admin/attendance/calendar.php` — terms + day overrides (admins).
- `includes/attendance.php` — RBAC + data helpers.
- `includes/attendance_report.php` — notices, absenteeism alerts, grids, CSV import.
- `database/migration_phase13.sql` — schema + seeds (reason codes, term 3 2026).

## Security review

- Every page calls `require_role(['teacher','academic_manager'])` (super admin bypasses) and
  re-checks class-level rights with `att_can_*` helpers.
- All database access is parameterised (`db_query`); user text is passed through `clean()` and
  `e()`; CSRF tokens on every POST (`require_csrf()`).
- Sensitive reason codes (`is_sensitive=1`) are filtered from dropdowns and masked as
  "Confidential" for delegated teachers.
- Ip/output: uploads are CSV-only parsing via `fgetcsv` in `att_import_csv`; no HTML allowed.
- Audit trail on registrations, roster changes, delegations and reason edits (`audit()` →
  `audit_logs`).
- Test accounts, records and audit rows created during development were removed; the module was
  exercised end-to-end as class teacher, delegated teacher, and administrator.
## Academic years & permanent identity (Phase 1)
- `academic_years` registry: year+status(open/closed), backfilled from every year already in
  use (2026, 2027). Helpers: `att_academic_years()`, `att_year_is_open()`,
  `att_year_label()`.
- `attendance_students.admission_no` now unique (duplicate test pair renamed 5006 -> 5006-2).
- `attendance_enrollments.status` gained `'graduated'` (history still preserved).
- Migration: `database/migration_phase17.sql` (additive only; backup taken before applying).

## Student academic history (Phase 2)
- New page `admin/attendance/student_history.php` shows a student's admission no, UPI, and a
  per-year table: class / stream / class teacher (exact assignment for that term+year) /
  attendance % / status / enrolled-on & left-on, plus an attendance-by-year breakdown.
- Linked from the Roster "Actions" column and the Manage modal. Teachers may open it only from a
  class they manage; admins can open any student.
- Helpers added: `att_student_history_rows()`, `att_student_year_stats(,)`,
  `att_class_teacher_for_period(,,)` (historical, year-scoped lookup).
- Promotions create new enrollment rows and never touch old ones or attendance records
  (verified end-to-end 2026 -> 2027; sample data cleaned up afterwards).

## Teacher class-teacher assignment (Phase 3)
- `admin/users/teacher_assign.php` is now year-scoped. A **Roster view: term** + **Academic
  year** selector drives both the roster/transfer section and where new class-teacher duties are
  saved. Saving a class-teacher assignment writes a canonical `term=1` row for the selected
  academic year (`attendance_class_teachers`), so "2028 + Form 1B -> Teacher Mary" is expressible
  directly.
- One teacher per class & year: repicking a class for the same year upserts the existing row;
  different years keep separate historical rows. A class in the "Currently class teacher of"
  list shows the latest year its duty was set/re-affirmed and is de-duplicated.
- Carry-over behaviour (user decision) is unchanged: duties persist across terms/years until
  revoked, reassigned to another teacher (newest non-revoked row wins), or the account is
  deactivated. Un-ticking a class in the form (or **Revoke**) still revokes access everywhere.
- Teacher dashboard (`admin/teacher/index.php`) and My Students
  (`admin/teacher/students.php`) label each class-teacher role with the year it was set
  ("Class teacher · since 2026") using the active (persistent) lookup, so the new academic
  year's assignment is applied automatically when it is created.
- Helpers added: `att_teacher_assignments(,)` (exact-year active rows) and
  `att_class_teacher_assignment_year(,)` (year of the row currently granting the duty).
