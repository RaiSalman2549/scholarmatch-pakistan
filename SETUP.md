# Installation and operation

## Requirements

Install XAMPP with Apache 2.4, PHP 8.1+ and MySQL/MariaDB. The checked environment uses PHP 8.2.12 and MariaDB 10.4.32. Enable PHP extensions `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` and `curl`. Sessions are stored in `storage/sessions/`, not the shared XAMPP temp folder. No Composer, Node, npm or Python installation is needed.

## Option A: run from the current workspace

First obtain the complete source using `git clone https://github.com/RaiSalman2549/scholarmatch-pakistan.git`, or **Code → Download ZIP** on GitHub. Extract downloaded files before running scripts. With the ZIP option, the folder is normally named `scholarmatch-pakistan-main`; open that folder or rename it to `scholarmatch-pakistan`. Keep all project subdirectories together.

1. Start **MySQL** using XAMPP Control Panel. Leave existing websites as they are.
2. Open PowerShell in `scholarmatch-pakistan`.
3. Run:

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\start-local.ps1
   ```

4. Open `http://localhost:8088`. The script creates `.env` from the example if absent and imports schema/seed into an empty database. An existing installation is preserved.
5. Run administrator setup as described below.

This launcher uses XAMPP's real Apache/PHP module with a dedicated configuration under `.runtime/`. It binds only `127.0.0.1:8088`, starts hidden, serves `public/` and leaves the usual Apache on port 80 unchanged. Start MySQL first. It does not change Windows execution policy permanently.

For a different XAMPP location or port:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\start-local.ps1 -XamppPath D:\xampp -Port 8089
```

If `.env` already exists, set `APP_URL=http://localhost:8089` yourself. Never mix `localhost` and `127.0.0.1` when opening a session. To validate the Apache configuration without launching, pass `-CheckOnly`. To stop only this project's Apache:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\start-local.ps1 -Stop
```

## Option B: standard XAMPP htdocs

1. Copy the complete project folder to `C:\xampp\htdocs\scholarmatch-pakistan`.
2. Copy `.env.example` to `.env`. If copying an already configured workspace, update the copied `.env` instead:

   ```dotenv
   APP_ENV=production
   APP_URL=http://localhost/scholarmatch-pakistan/public
   APP_TIMEZONE=Asia/Karachi
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=scholarmatch_pakistan
   DB_USER=root
   DB_PASS=
   AI_PROVIDER=off
   AI_MODEL=
   AI_API_KEY=
   ```

3. Start Apache and MySQL in XAMPP Control Panel.
4. Open PowerShell in the copied project directory and run:

   ```powershell
   & C:\xampp\php\php.exe bin\install.php
   ```

5. Open `http://localhost/scholarmatch-pakistan/public/`.

The empty `root` password is only the usual local XAMPP database default, not an administrator login. Use your actual database account credentials if they differ. Do not expose a local root database account publicly.

## Manual database import

Use either the installer or this procedure; do not import seed data twice.

1. In phpMyAdmin, import `database/schema.sql`. It creates/selects `scholarmatch_pakistan` and creates 17 tables.
2. Import `database/seed.sql`. It inserts lookup values, 13 providers and 20 programme records in a transaction.
3. Confirm the `scholarships` table contains 20 records.
4. Set matching database settings in `.env`.

For the MySQL command-line client, open it and run:

```sql
SOURCE C:/path/to/scholarmatch-pakistan/database/schema.sql;
SOURCE C:/path/to/scholarmatch-pakistan/database/seed.sql;
```

The SQL files explicitly select the default database. For a different database name use `bin/install.php`, which applies the configured name safely. The installer does not overwrite a non-empty installation. Back up any existing data before schema changes.

## Administrator setup and recovery

There are **no default web credentials** and no public setup endpoint.

To choose a password without echoing it or placing it in shell history:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-admin.ps1
```

Alternatively generate one securely:

```powershell
& C:\xampp\php\php.exe bin\admin.php create your-email@example.com
```

The second method prints the generated password once. Save it privately, visit `index.php?page=login` and change it under **Settings → Change your password**. Web password changes require the current password and matching new passwords. Passwords must be 12–72 bytes; use a password manager and ASCII passphrases if unsure about byte length.

Local recovery:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-admin.ps1 -Reset
```

Or `php bin/admin.php reset your-email@example.com` to print a new random password. CLI access is privileged; do not provide these scripts over the web. Other sessions expire after 30 minutes of inactivity; for immediate revocation after an account compromise, invalidate its sessions or deactivate the account as part of incident handling.

## Daily administration

See the [user guide](docs/user-guide.md) for complete student and administrator workflows after installation.

Add or select a provider, then create a scholarship. Add document labels in Settings before selecting them on a record. A verified current cycle needs opening, closing and last-verification dates; the verification date cannot be in the future. Confirm full official criteria first. Archive to hide a programme, restore to republish it, and archive before permanent deletion. Both archival and deletion request confirmation.

Contact inquiries appear in the administrator inbox; mark them read after review. No external mail server is required. Changes appear in Activity log. Configure AI using [AI_SETUP.md](AI_SETUP.md).

## Deployment and backups

Prefer an Apache virtual host whose `DocumentRoot` is the project's `public/` directory. The included `.htaccess` rules also protect a standard `htdocs` installation; enable `mod_rewrite` and `AllowOverride All`. Use an HTTPS `APP_URL` on public deployments, a least-privilege database account and backups. Grant the PHP account write access to `storage/` and `public/uploads/`; do not make all code world-writable.

Back up the SQL database and uploaded images. Keep `.env` private. Schedule `php bin/maintenance.php` daily or run it manually to prune expired request limits and old AI outcome logs. Set contact/audit retention according to the deploying institution's policy.

## Troubleshooting

| Symptom | Check / fix |
| --- | --- |
| Port 8088 refused | Start the launcher, confirm MySQL is running, inspect `.runtime/apache-error.log`. If another app uses the port choose a new one and update `APP_URL`. |
| Sandbox reports Apache worker access denied | Run the local launcher in your normal PowerShell account or approve the local server action in your development tool. Do not disable Windows security. |
| Database/service unavailable | Check MySQL, `.env`, imported tables, PHP extensions and `storage/php-error.log`. |
| Invalid/expired CSRF session | Refresh the form. Keep the hostname/path identical to `APP_URL`; ensure `storage/sessions/` is writable and cookies are enabled. |
| CSS/icons missing | Check `APP_URL`, copy all of `public/assets/`, including `vendor/fonts/`, and hard-refresh cached assets. |
| No open programmes/calendar events | Initial programme windows are unverified. This is intentional. Verify an official current call and enter its real dates. |
| No matches | Inspect excluded-requirement reasons; try without Open only if researching unconfirmed programmes. Do not falsify profile values. |
| Login temporarily blocked | Account limit: 5 attempts/15 minutes; IP limit: 20 attempts/15 minutes. Wait for expiry. |
| Logo upload rejected | PNG/JPEG/WebP only; actual MIME and dimensions checked; max 2 MB and 4000 × 4000. Check PHP upload limits too. |
| AI built-in guidance appears | Check provider/model/key, administrator enable setting, cURL, TLS certificates and provider quota. The application remains functional. |

`APP_ENV` labels the environment; errors are deliberately never printed into public responses. Technical details remain in the protected application log.
