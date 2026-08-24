# Kangema High School — Digital Information & Management System

A complete, production-structured web application: a public school website
backed by MySQL, and a role-based admin dashboard for managing every piece
of content — built with PHP 8+ (PDO), MySQL, HTML5, CSS and vanilla JS
(Chart.js for charts), per the project brief's preferred stack.

Beyond publishing content, the system now runs **tracked workflows**
(admissions enquiries, complaints & feedback, maintenance work orders),
an **operations module** (asset register linked to maintenance history), a
**document management centre** with approval pipelines and versioning, and
**global site search**. Every status change is recorded in a shared
`workflow_events` history and the audit log — nothing is entered twice and
nothing disappears without a trace.

---

## 1. Quick start (local development)

Requirements: PHP 8.1+, MySQL 8+ or MariaDB 10.4+, the `pdo_mysql` and
`fileinfo` PHP extensions (both are part of a standard PHP install).

```bash
# 1. Create the database and load the schema + seed data
mysql -u root -e "CREATE DATABASE kangema_highschool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root kangema_highschool < database/schema.sql
mysql -u root kangema_highschool < database/seed.sql

# (Existing installs from before the workflow phase: run instead)
# mysql -u root kangema_highschool < database/migration_phase3.sql
```

```bash
# 2. Create a dedicated app database user (recommended over using root)
mysql -u root -e "
  CREATE USER 'khs_app'@'127.0.0.1' IDENTIFIED BY 'choose_a_strong_password';
  GRANT ALL PRIVILEGES ON kangema_highschool.* TO 'khs_app'@'127.0.0.1';
  FLUSH PRIVILEGES;"

# 3. Copy the environment example and fill in your DB credentials
cp .env.example .env
# then edit .env, or export the same variables in your shell / web server config

# 4. Serve the app (PHP's built-in server is fine for local development)
DB_HOST=127.0.0.1 DB_USER=khs_app DB_PASS=choose_a_strong_password \
DB_NAME=kangema_highschool APP_ENV=local php -S localhost:8000
```

Visit `http://localhost:8000/index.php` for the public site and
`http://localhost:8000/admin/login.php` for the admin panel.

**Default admin login** (change immediately after first login):
- Username: `admin`
- Password: `ChangeMe!2026`

### Production deployment
Point your web server's document root at this folder. With Apache, make
sure `.htaccess` files are honoured (`AllowOverride All`) so `/logs` and
`/uploads` stay protected. Set real environment variables for `DB_HOST`,
`DB_USER`, `DB_PASS`, `DB_NAME`, `APP_ENV=production`, and `APP_URL`
instead of shipping a `.env` file. Serve over HTTPS — the session cookie
is marked `secure` automatically once `$_SERVER['HTTPS']` is set.

### Deploying in a subfolder (e.g. XAMPP's `htdocs/kangema-app`)
The app works correctly whether it's deployed at the domain root
(`http://example.com/`) or in a subfolder
(`http://localhost/kangema-app/`) with **no manual configuration**.
`config/config.php` auto-detects the base path by comparing the app's
own filesystem location against the web server's `DOCUMENT_ROOT`, and
every internal link, redirect, and uploaded-file URL is built through
the `url()` / `upload_url()` helpers (see `includes/functions.php`) so
it's always correctly prefixed. If auto-detection ever gets it wrong
(e.g. behind a reverse proxy that rewrites paths), set the
`APP_BASE_PATH` environment variable explicitly, e.g. `APP_BASE_PATH=/kangema-app`.

**Rule for future edits:** never hardcode an internal path like
`href="/admin/index.php"` — always write `href="<?= url('/admin/index.php') ?>"`,
and always call `redirect('/admin/index.php')` rather than building a
`Location:` header by hand. Any file path stored in the database
(uploaded images/documents) should be rendered with `upload_url($path)`,
not echoed directly.

---

## 2. Architecture

```
kangema-app/
├── index.php                 Public homepage (entry point)
├── config/
│   ├── config.php             Constants, reads environment variables
│   ├── database.php           PDO connection + safe query helper
│   └── bootstrap.php          Wires everything together — required by every entry point
├── includes/
│   ├── logger.php             Central error/exception logging (writes to /logs)
│   ├── functions.php          CSRF, sanitisation, flash messages, uploads, settings()
│   ├── auth.php                Session auth, login throttling, role checks, audit log
│   ├── workflow.php            Declarative status pipelines shared by every workflow
│   ├── mailer.php              Outbound email + internal notifications (logs/mail.log)
│   ├── header.php / footer.php         Public site layout
│   └── admin_header.php / admin_footer.php   Admin panel layout (sidebar, topbar)
├── pages/                     Every public page (about, academics, news, contact,
│                              admissions, feedback, report_issue, documents, search, ...)
├── admin/                     Admin panel — login, dashboard, and one folder per module
│   ├── news/ events/ gallery/ academics/ facilities/ leadership/
│   ├── messages/ finance/ settings/ alumni/
│   ├── enquiries/ feedback/    Workflow queues (admissions, complaints)
│   ├── maintenance/ assets/    Operations module
│   ├── documents/              Document management centre
│   └── users/                  Staff accounts (super admin only; super-admin
│                               accounts themselves are database-managed)
├── assets/
│   ├── css/style.css           Single stylesheet — every color defined once in :root
│   └── js/main.js              Nav, gallery lightbox, Chart.js wiring, confirm dialogs
├── uploads/                    User-uploaded files, PHP execution blocked via .htaccess
├── logs/                       Error/event logs, blocked from direct web access
├── backups/                    Database dumps (web access blocked; git-ignored)
├── scripts/
│   └── backup-db.bat           XAMPP mysqldump backup + 30-day retention (Task Scheduler)
├── docs/
│   └── disaster-recovery.md    Backup schedule, restore procedure, restore testing log
└── database/
    ├── schema.sql              Full normalized schema
    ├── migration_phase3.sql    Additive upgrade for pre-workflow installs (idempotent)
    └── seed.sql                Roles, a working admin login, and clearly-marked sample content
```

Public pages and admin pages are kept in separate folders, each admin
script explicitly calls `require_role([...])` before doing anything else,
and the whole app funnels through one `config/bootstrap.php` so session
handling, error logging and the database connection are configured
identically everywhere.

---

## 3. Error logging (`/logs`)

Every error, uncaught exception, failed login, CSRF rejection, and upload
failure is written to its own log file automatically — nothing needs to
be added at each call site:

| File | What's logged |
|---|---|
| `app.log` | General application-level issues (failed non-critical queries, etc.) |
| `php-errors.log` | PHP warnings/notices/errors, via `set_error_handler` |
| `exceptions.log` | Uncaught exceptions, via `set_exception_handler` |
| `database.log` | PDO/SQL failures |
| `auth.log` | Login/logout/lockout events |
| `upload.log` | Rejected or failed file uploads (bad MIME type, too large, etc.) |
| `security.log` | CSRF failures, permission-denied attempts, spam-trap hits |
| `mail.log` | Reserved for future email/SMTP integration |
| `api.log` | Reserved for future AJAX/API endpoints |

Each line is timestamped and includes context as JSON, e.g.:
```
[2026-08-21 09:09:12] Call to undefined function mb_substr() {"file":"/pages/article.php","line":29,"trace":"#0 {main}"}
```

The `/logs` folder itself is blocked from direct web access (`.htaccess`
+ an `index.php` that returns 403), so log contents are never exposed to
visitors. In `APP_ENV=production`, raw error messages are never shown to
the browser — visitors see a generic message while the real detail goes
to the relevant log file for a developer to review.

---

## 4. Security measures implemented

- **Authentication**: bcrypt password hashing (`password_hash` /
  `password_verify`), session regeneration on login, secure/HttpOnly/
  SameSite session cookies.
- **Brute-force protection**: accounts lock for 15 minutes after 5 failed
  login attempts; every attempt is logged.
- **CSRF protection**: every state-changing form includes a token,
  verified with `hash_equals()` before any write happens.
- **SQL injection protection**: 100% prepared statements via PDO, with
  `PDO::ATTR_EMULATE_PREPARES => false` for real server-side prepares.
- **XSS protection**: all dynamic output passed through `e()`
  (`htmlspecialchars`) before rendering.
- **File upload validation**: MIME type checked with `finfo` (not just
  the file extension), size-limited, renamed to a random filename, and
  `/uploads` blocks PHP execution via `.htaccess` even if a malicious
  file slipped through.
- **Role-based access control**: `super_admin`, `content_manager`,
  `academic_manager`, `finance_manager`, `editor`, `operations_manager` —
  each admin script declares which roles may access it via `require_role([...])`.
- **Audit logging**: every create/update/delete/login/logout by an admin
  user is recorded in the `audit_logs` table and shown on the dashboard.
- **Spam protection**: public forms use a honeypot field in addition to
  CSRF and server-side validation.

## 4b. Tracked workflows

Six pipelines are declared once in `includes/workflow.php`; transitions run
inside transactions, are validated against the pipeline map (illegal moves
are rejected and logged to `security.log`), stamp automatic timestamps, and
append to both `workflow_events` and the audit log:

| Entity | Pipeline |
|---|---|
| Admissions enquiry | New → Under Review → Responded → Closed |
| Feedback / complaint | Submitted → Assigned → Investigating → Resolved → Closed |
| Maintenance work order | Reported → Assigned → In Progress → Completed → **Verified** |
| Document | Draft → Reviewed → Approved → Published → Archived |
| News article | Draft → Review → Approved → Published → Archived (editors stop at Review) |
| Development project | Proposed → Approved → Funded → In Progress → Completed |

Public submitters receive a reference/tracking code (`KHS-FB-…`, `KHS-MR-…`)
and can follow progress on the site; internal notes stay private while
resolution summaries become visible once resolved. The admin dashboard
shows open counts for every queue plus overdue document reviews.

## 4c. Backups

Run `scripts\backup-db.bat` manually or via Task Scheduler (daily 02:00) —
it dumps the database to `backups/` with a timestamped filename, keeps 30
days, and logs each run. Restore steps, off-server copy rules and the
restore-testing log live in `docs/disaster-recovery.md`.

---

## 5. Content management

Every piece of public content is editable from the admin dashboard —
nothing requires touching code:

- **Homepage & settings** (`Admin → Homepage & Settings`) — school name,
  motto, intro text, principal's welcome, vision/mission, stats, contact
  details, Google Maps embed.
- **News** — create, edit, publish/draft/archive, upload a featured image,
  set SEO title/description. Public news list and article pages read
  live from the database.
- **Events** — date/time/venue, shown automatically on the homepage and
  the events page once the date is in the future.
- **Gallery** — upload with category and title; the public gallery page
  filters and opens a lightbox automatically.
- **Academic Performance** — add a year's mean score, mean grade,
  candidate count and transition rate; the public Academics page charts
  update immediately (Chart.js, fed by real query results).
- **KCSE Results publishing** — a results row only appears on the public
  Results page once explicitly marked "Published."
- **Grade Distribution** (`admin/academics/results_grades.php`) — enter
  the number of students per grade band (A, A-, B+, …) for a chosen
  year; feeds the public Academics page's grade-distribution bar chart.
- **Subjects** (`admin/academics/subjects.php`) — record each subject's
  mean grade and trend (improving/stable/declining) per year; feeds the
  "Best-performing subjects" table on the public Academics page.
- **Achievements** (`admin/academics/achievements.php`) — add/delete
  school achievements shown on the homepage and Academics page.
- **Facilities, Leadership & History, Finance (fees & projects), Alumni
  approval, Contact Messages** — each has its own CRUD screens under the
  matching sidebar group.

---

## 6. Important note on placeholder content

Per the project brief, no official school information (founding date,
real KCSE scores, principal's name, phone numbers, fees, etc.) has been
invented. `database/seed.sql` loads clearly-labelled sample/placeholder
values (e.g. "SAMPLE DATA — replace with verified KCSE records") purely
so the site and charts have something to display out of the box. Replace
every placeholder via the admin dashboard before going live.

---

## 7. What would come next for a full production rollout

The core roadmap (public portal, CMS, workflows, operations, documents,
search, backups) is implemented. Remaining polish before launch: real SMTP
transport behind `khs_mail()` (XAMPP's `mail()` needs sendmail configuration),
image optimisation/WebP conversion on upload, an XML sitemap generator, and
a CI step that runs `php -l` and a linter on every commit.
