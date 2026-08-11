# PharmaWholesale UK — MVC Edition

A UK pharmaceutical wholesale management system: suppliers, products,
purchase orders, deliveries, invoices, contracts, temperature logs
(UK GDP cold-chain compliance), activity/audit log, notifications,
reports, and role-based permissions.

This is the MVC-refactored version of the original flat-PHP app —
every legacy URL (`suppliers.php`, `invoice_view.php?id=5`, etc.) still
works unchanged, but the implementation underneath is now split into
Controllers / Models / Views (`app/Controllers`, `app/Models`,
`app/Views`) instead of one big file per page.

## Deploying on cPanel (shared hosting)

1. **Upload:** Extract this zip into your domain's document root
   (e.g. `public_html/` or a subdomain folder). Every file at the top
   level of the zip (`index.php`, `.htaccess`, `app/`, `assets/`,
   `install.sql`, etc.) should end up directly in that folder — don't
   nest it inside an extra subfolder.
2. **Requirements:** PHP 8.0+ with the `pdo_mysql`, `mbstring`,
   `session`, and `json` extensions (all standard on cPanel), plus
   `mod_rewrite` enabled (also standard).
3. **Create a MySQL database** via cPanel's MySQL Databases tool —
   note the database name, username, and password (cPanel usually
   prefixes these with your account name, e.g. `cpaneluser_pharma`).
4. **Run the installer:** visit `https://yourdomain.com/install.php`
   in a browser. It will:
   - Check PHP version/extensions and file permissions.
   - Ask for your database host/name/user/password (usually
     `localhost` on cPanel) and test the connection.
   - Import the full schema (`install.sql`) and seed data.
   - Write your credentials into `app/config.php` automatically.
   - Verify the install actually works end-to-end.
   - Create `install.lock` so the installer refuses to run again by
     accident (protects against wiping your data later).
5. **Log in** at `https://yourdomain.com/login.php` with the default
   seeded admin account:
   - Email: `admin@pharma.com`
   - Password: `Admin@1234`
   - **Change this password immediately** after your first login
     (top-right user menu → My Profile → Change Password).
6. **File permissions:** `app/config.php` and the `logs/` directory
   need to be writable by PHP during install; cPanel's default PHP
   user/group ownership is normally sufficient without extra `chmod`.

### If you need to reinstall / point at a different database

`install.php` refuses to run again once `install.lock` exists. To
force it to run anyway (⚠️ this can re-import the schema and disturb
existing data — back up your database first), visit:

```
https://yourdomain.com/install.php?force=reinstall
```

### Security note

`.htaccess` already blocks direct browser access to `app/`, `logs/`,
and any `.sql`/`.md`/`.log` file. Once installed, you may optionally
also remove or rename `install.php` and `install.sql` from the server
entirely for extra peace of mind — the app itself doesn't need them
after setup.

## What's not included

`dev-router.php` was only used during development to run this app
under PHP's built-in `php -S` server (which doesn't read `.htaccess`).
It is harmless to leave on a real Apache/cPanel server (nothing calls
it), but it isn't needed there — Apache's `.htaccess` handles all the
URL rewriting on its own.

## Project structure

```
index.php            Front controller — every request routes through here
.htaccess             Apache rewrite rules (legacy-URL → route mapping)
install.php / install.sql   First-run setup wizard + database schema
app/
  Controllers/        One controller per module (business logic + request handling)
  Models/             One model per module (SQL queries)
  Views/               One folder per module (HTML templates)
  Core/                 Framework internals (Router, Database, Session, Config) — do not edit
  Helpers/               Shared helper functions (Auth, ActivityLog, formatting) — do not edit
  config.php           Database/app config — auto-written by install.php, do not edit by hand
assets/                CSS/JS/images
logs/                    Application log files (not web-accessible)
```

## Documentation for developers

- `CONVENTIONS.md` — coding conventions every module follows.
- `PROGRESS.md` — module-by-module build/verification tracker.
- `COMPLETED_MODULES.md` — detailed record of what was built and how
  each module was verified (all 16 modules are complete).
- `PENDING_MODULES.md` — remaining housekeeping items (all module work
  is done; only deployment polish remains).

## Release / regression checklist

Before deploying a handoff ZIP, read `RELEASE_CHECKLIST.md` and run `scripts/regression_smoke_test.sh` in a PHP/MySQL staging environment.

## cPanel deployment guide

For production/cPanel deployment, read `CPANEL_DEPLOYMENT.md`. For a static handoff check without PHP/MySQL, run `scripts/static_preflight.sh`.

## Final regression plan

For final staging validation, read `FINAL_REGRESSION_PLAN.md` and record results in `STAGING_TEST_REPORT_TEMPLATE.md`. Helper scripts: `scripts/php_lint_all.sh`, `scripts/test_install_sql.sh`, and `scripts/regression_smoke_test.sh`.

## Go-live runbook

For the final production handoff, read `GO_LIVE_RUNBOOK.md`, `KNOWN_LIMITATIONS.md`, and `CHANGELOG.md` in addition to the release checklist.

## Security hardening and troubleshooting

Before production, read `SECURITY_HARDENING.md` and `TROUBLESHOOTING.md`. Backup helpers are available in `scripts/backup_database.sh` and `scripts/restore_database.sh`.

## User training and migration

Use `USER_TRAINING_GUIDE.md` for role-based training and `DATA_MIGRATION_GUIDE.md` before importing existing operational data. Generate a release checksum manifest with `scripts/make_manifest.sh`.

## Route coverage

See `ROUTE_COVERAGE.md` for the current list of routes covered by `scripts/regression_smoke_test.sh`.

## Route map audit and permissions checklist

Run `scripts/route_map_audit.py` or `scripts/static_preflight.sh` to statically validate route mappings. Use `PERMISSIONS_MATRIX_CHECKLIST.md` when configuring non-admin roles.

## Final handoff summary

Read `FINAL_HANDOFF_SUMMARY.md` for the current project status, critical validation warning, and the main documentation index. Static SQL validation is available via `scripts/install_sql_audit.py` and is included in `scripts/static_preflight.sh`.

## Final release notes

For the v13 release-candidate handoff, read `FINAL_RELEASE_NOTES.md` and `NEXT_STEPS.md`.

## Staging quickstart

For a concise staging validation flow, read `STAGING_QUICKSTART.md`. For post-go-live monitoring, read `POST_DEPLOYMENT_MONITORING.md`.

## Upload standard

A shared upload helper is documented in `UPLOAD_STANDARD.md` and implemented at `app/Helpers/UploadHelper.php`.
