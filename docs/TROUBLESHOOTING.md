# Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| Blank page or "ITOMS: application folder not found" | `itoms_private/` (or `app/`) wasn't uploaded next to `index.php`. Re-upload the whole `htdocs/` contents. |
| Redirect loop to `/install/` | `storage/installed.lock` missing/unwritable. Re-run the wizard to the end or create the file. |
| 500 error everywhere | Read `itoms_private/storage/logs/app-YYYY-MM.log`. Typical: wrong DB credentials in `config/local.php`, PHP < 8.0 (set PHP 8.x in the control panel), missing `pdo_mysql`. |
| "The database is temporarily unavailable" | Host name/user/password wrong, or the free MySQL server is busy. InfinityFree DB host is `sqlNNN.infinityfree.com`, not `localhost`. |
| Pretty URLs 404 (`/tickets`) | `.htaccess` was not uploaded (hidden file) or `mod_rewrite` disabled. Re-upload `htdocs/.htaccess`. |
| CSS/JS missing, unstyled pages | Site is in a sub-folder but `.htaccess`/files misplaced; open `/assets/css/app.css` directly to test. |
| Can't sign in, "Too many failed attempts" | 5 wrong tries lock the email for 15 min (25 per IP). Wait, or delete rows in `login_attempts`. |
| "Your session expired or the form was invalid" (419) | Page open too long or cookies blocked. Reload and retry. |
| Reset email never arrives | SMTP not configured/blocked. Ask a Super Admin to set a password in *Users*. See the delivery log in *System settings*. |
| Manual check says "Hostname could not be resolved" / connection error | Host blocks outbound DNS/HTTP, or the URL is wrong/private (blocked on purpose). |
| Ingest returns an HTML page | Host's bot-protection challenge. Use `X-ITOMS-Token`, a different monitor, or manual checks. |
| Backup stalls at a table | Reload *Admin → Backups*; if still stuck start a new one. Check disk quota. |
| Upload rejected | Allowed: png, jpg, gif, pdf, txt, log up to 4 MB; content must match the extension. |
| PWA won't install / offline page not showing | Needs HTTPS (or localhost). Visit the site once online, reload, then retry. Clear site data and reload if a stale service worker is stuck. |
| "OFFLINE" banner while online | Browser reports no network; check VPN/captive portal. |
| Dates look an hour off | All times are stored and shown in UTC (labelled). |
