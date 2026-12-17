# Testing

Three automated suites. Results of the last run are written to `docs/TEST_REPORT.md` (PHP suite) — never edited by hand.

## 1. PHP / HTTP integration suite (384 checks)
Needs PHP 8 with curl+gd, MariaDB/MySQL, the sample data, and the dev server:
```
mysql -e "CREATE DATABASE itoms_database CHARACTER SET utf8mb4; CREATE DATABASE itoms_restore_test CHARACTER SET utf8mb4"
mysql -e "CREATE USER 'itoms'@'localhost' IDENTIFIED BY 'itoms_test_pw'; GRANT ALL ON itoms_database.* TO 'itoms'@'localhost'; GRANT ALL ON itoms_restore_test.* TO 'itoms'@'localhost'"
# config/local.php with APP_ENV=local and those credentials, then install schema+seed (wizard or CI snippet in .github/workflows/tests.yml)
php tools/seed_demo.php && echo ok > storage/installed.lock
php -S 127.0.0.1:8099 -t public public/index.php &
php tests/run.php            # all groups, or: php tests/run.php security loans
```
Folders: `tests/auth, helpdesk, assets, loans, knowledge, monitoring, offline, security, integration`. They drive the real app over HTTP with a cookie jar and CSRF handling and check the database afterwards (permissions matrix, IDOR, SQLi/XSS/CSRF payloads, uploads, SLA escalation, optimistic locking, loan double-booking under row locks, SSRF guard, ingest tokens, backup → verify → tamper → restore round trip, dashboard numbers vs. SQL).

## 2. Demo (browser simulation, 62 checks)
`npm i jsdom fake-indexeddb` (anywhere), then `NODE_PATH=<that node_modules> node tests/integration/demo.test.js`. Serves `/demo` under `/it-operations-management-system/demo/`, signs in as all six roles, loads 26 routes each, and runs the main workflows.

## 3. Offline client (14 checks)
`NODE_PATH=… node tests/offline/queue.test.js` runs `offline.js` with fake IndexedDB and a mocked server: queueing, reconnect sync with CSRF, confirmation removes items, conflicts are kept, duplicates, expired sessions, retries, per-user isolation.

## What is NOT automated (do these by hand before go-live)
- **Real browser offline/PWA install** (service-worker caching, "Add to Home screen", Background Sync). jsdom cannot run service workers. Follow OFFLINE_MODE.md → *Try it* in Chrome and on a phone.
- **Responsive layout** on desktop / tablet / mobile: the CSS has breakpoints at 900 px and a print stylesheet, and tests assert they exist, but nobody has looked at it on real screens in this build. Check the dashboard, a table page, a form and the login page at 1280, 820 and 390 px.
- **Apache `.htaccess` rules** (private folder denial) — only testable on the real host; see INFINITYFREE_DEPLOYMENT.md step 6.
- **Real SMTP delivery** and **InfinityFree outbound limits**.
- Independent security review / penetration test.

## 4. Package installer check
`tests/integration/package_install_check.php` drives the web installer of an **unpacked InfinityFree package** (serve its `htdocs/` with `php -S 127.0.0.1:8100 -t htdocs htdocs/index.php`, empty database): welcome, requirements, wrong/right DB password, schema install, weak/strong admin password, lock, sign-in, every admin page, backup, and "no demo data in production". It passed on the 1.0.0 package. It cannot test Apache `.htaccess` behaviour.
