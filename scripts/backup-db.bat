# =========================================================
# Kangema High School — Automated database backup (XAMPP/Windows)
# Schedules via Task Scheduler; see docs/disaster-recovery.md.
#
#   schtasks /Create /SC DAILY /ST 02:00 /TN "KHS DB Backup" ^
#            /TR "'C:\xampp\htdocs\kangema-portal\scripts\backup-db.bat'"
#
# Edit MYSQLDUMP / BACKUP_DIR below if your install lives elsewhere.
# =========================================================
@echo off
setlocal

set DB_NAME=kangema_highschool
set DB_USER=root
set MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
set BACKUP_DIR=%~dp0..\backups
set RETENTION_DAYS=30

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

set TS=%date:~10,4%-%date:~4,2%-%date:~7,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set TS=%TS: =0%
set OUTFILE=%BACKUP_DIR%\%DB_NAME%_%TS%.sql

echo [%date% %time%] Backup starting >> "%BACKUP_DIR%\backup.log"

"%MYSQLDUMP%" --user=%DB_USER% --single-transaction --routines --triggers --events %DB_NAME% > "%OUTFILE%"

if %errorlevel% neq 0 (
    echo [%date% %time%] BACKUP FAILED exit code %errorlevel% >> "%BACKUP_DIR%\backup.log"
    del "%OUTFILE%" 2>nul
    exit /b 1
)

echo [%date% %time%] Backup OK: %OUTFILE% >> "%BACKUP_DIR%\backup.log"

forfiles /p "%BACKUP_DIR%" /m *.sql /d -%RETENTION_DAYS% /c "cmd /c del @path" 2>nul
endlocal
