# Deploying to InfinityFree

Everything below uses only the InfinityFree control panel, an FTP client (FileZilla) and a browser. No SSH, Git, Node or cron.

## 0. What you get in the package
```
itoms-infinityfree/
  htdocs/                 ← upload the CONTENTS of this folder to your account's htdocs/
    index.php, .htaccess, manifest.json, service-worker.js, offline.html
    assets/  install/  uploads/
    itoms_private/        ← private code, config, storage (blocked from the web by .htaccess)
  database-schema-for-phpmyadmin.sql   (only needed if you prefer importing by hand)
  UPLOAD-INSTRUCTIONS.md  INSTALLATION.md  LICENSE
```
InfinityFree does not allow folders above `htdocs`, so ITOMS keeps its private code in `htdocs/itoms_private/` and protects it with `.htaccess` deny rules (step 6 proves they work).

## 1. Create the account and domain
Sign up, create a hosting account, and note the *FTP host/username/password* (Control panel → *FTP Details*). Use your free subdomain or a custom domain.

## 2. Create the database
Control panel → **MySQL Databases** → create a database. InfinityFree prefixes the name (e.g. `if0_12345678_itoms`). Write down: **host** (like `sql123.infinityfree.com`), **database name**, **user** (same as account prefix) and **password**. (The project's default name `itoms_database` is for local use; on InfinityFree the prefixed name is mandatory.)

## 3. Turn on HTTPS
Control panel → *Free SSL Certificates* → request one for your domain and install it (can take minutes to hours). You can finish the install before SSL is ready and enable "Force HTTPS" later in `itoms_private/config/local.php` (`'FORCE_HTTPS' => true`).

## 4. Upload
Connect with FileZilla. Open `htdocs/` on the server, delete InfinityFree's placeholder `index2.html`, and upload the **contents** of the package's `htdocs/` folder (so that `htdocs/index.php` and `htdocs/itoms_private/` exist). Make sure the hidden file `.htaccess` was uploaded (enable "Show hidden files"). Alternatively upload the ZIP through the control panel's *Online File Manager* and extract it there.

Do **not** upload `config/local.php` from a development machine, any `.env`, or database dumps.

## 5. Run the installer
Open `https://your-domain/install/`. Enter the database details from step 2 (host is **not** `localhost` on InfinityFree). Choose your organisation name, administrator e-mail and a strong password. At the end click *Lock installer*. Then delete the `htdocs/install/` folder via FTP (recommended).

## 6. Verify the protection rules (do not skip)
In a private browser window each of these must show **403 Forbidden** (or 404), never a download or a blank page with content:
- `https://your-domain/itoms_private/config/app.php`
- `https://your-domain/itoms_private/storage/installed.lock`
- `https://your-domain/itoms_private/app/bootstrap.php`
- `https://your-domain/itoms_private/database/schema.sql`
If any of them is reachable, stop and contact support or move to a host that supports a private folder above the web root; do not use the site for real data.

## 7. First steps after login
1. *Users* → add your team; *Roles & departments* → review the permission matrix.
2. *Admin → System settings* → set organisation name and support email; optionally configure SMTP (see INSTALLATION.md).
3. *Admin → Backups* → *Start backup*, then *Verify*, then *Download* a copy. Do this weekly.
4. On a phone or laptop, open the site and use *Install app / Add to Home screen* for the PWA.

## Limits of free hosting (read this)
- **No cron / background jobs.** Uptime checks run only when someone presses *Run manual check* or when an external service posts results. ITOMS never claims otherwise. Lazy jobs (SLA escalation, overdue loans) run when staff open the dashboard/lists.
- **Outbound connections may be restricted.** If manual checks report a connection error for sites that are really up, the host is blocking outbound requests. Use the external-monitor option.
- **Bot protection.** InfinityFree may answer non-browser clients (curl, scripts) with a JavaScript challenge page. If the monitoring *ingest* endpoint returns HTML instead of JSON, the host is challenging your monitor; use a browser-based monitor, a different host, or manual checks.
- **Hit and resource limits** apply; large attachments and long PHP requests are capped (ITOMS limits uploads to 4 MB and backs up in short steps).
- **Mail:** no PHP `mail()`; SMTP to an external provider may be blocked.
- No SLA from the host; keep downloaded backups off-site.

## Updating later
Upload changed files over the old ones (never overwrite `itoms_private/config/local.php` or `itoms_private/storage/`), then run any new SQL from `database/migrations/` in phpMyAdmin.
