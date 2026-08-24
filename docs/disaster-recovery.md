# Backup & Disaster Recovery — Kangema High School Portal

Ownership: the site administrator (super_admin) is responsible for backups,
restore testing and this procedure. Review every term.

## 1. What must be backed up

| Item | Location | Method |
|---|---|---|
| Database | MySQL `kangema_highschool` | `scripts/backup-db.bat` (mysqldump) |
| Uploaded files | `uploads/` (images, PDFs, maintenance photos) | file copy / robocopy |
| Configuration | `.env`, web server config | file copy (store securely — contains secrets) |

Logs (`logs/`) and caches do not need to be backed up.

## 2. Automated database backups

1. Confirm `scripts\backup-db.bat` points at your `mysqldump.exe` and DB user.
2. Register a daily 02:00 scheduled task:
   ```
   schtasks /Create /SC DAILY /ST 02:00 /TN "KHS DB Backup" ^
     /TR "'C:\xampp\htdocs\kangema-portal\scripts\backup-db.bat'"
   ```
3. Each run writes `backups/kangema_highschool_YYYY-MM-DD_HHMMSS.sql`,
   appends to `backups/backup.log` and prunes dumps older than 30 days.
4. Check `backups/backup.log` weekly; a missing daily entry means the task
   did not run.

## 3. Off-server copies

A backup on the same disk as the server is not a backup. At least weekly:

- Copy `backups/*.sql` + a zip of `uploads/` + `.env`
  to an external drive or cloud storage (OneDrive/Google Drive folder is fine).
- Keep at least one monthly copy for the full school year.

## 4. Restore procedure

1. Create/recreate an empty database:
   ```
   mysql -u root -e "CREATE DATABASE kangema_highschool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
2. Load the dump:
   ```
   mysql -u root kangema_highschool < backups\kangema_highschool_<date>.sql
   ```
   (The dump includes schema + data + triggers; no need to run schema.sql.)
3. Recreate the app DB user if needed:
   ```
   mysql -u root -e "CREATE USER 'khs_app'@'127.0.0.1' IDENTIFIED BY '...';
                     GRANT ALL PRIVILEGES ON kangema_highschool.* TO 'khs_app'@'127.0.0.1';"
   ```
4. Restore `uploads/`, `.env` from the off-server copy.
5. Log in at `/admin/login.php`; verify: dashboard loads, one news article
   renders publicly, one document downloads, search works.

## 5. Restore testing

Quarterly (start of each term): restore the latest backup into a scratch
database on a different machine or database name and complete step 5 above.
Record the date and result in the table below.

| Date | Restored by | Result |
|---|---|---|
| | | |

## 6. Failure scenarios checklist

- **Accidental content deletion** → restore latest dump to scratch DB,
  export just the affected rows, insert them back into production.
- **Disk failure** → rebuild server, restore DB + uploads + .env (§4).
- **Bad deployment** → `git checkout <last-good-commit>`, restore DB if the
  migration was destructive (all phase migrations so far are additive).
