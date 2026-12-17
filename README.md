# ITOMS — IT Operations Management System

Helpdesk, asset inventory, equipment loans, knowledge base and uptime monitoring in one self-hosted, offline-capable web app. Plain **PHP 8 + MySQL + vanilla JavaScript** — no framework, no Node.js, no cron, runs on free shared hosting such as InfinityFree.

> **▶ Live interactive demo:** `https://YOUR-USERNAME.github.io/it-operations-management-system/` *(placeholder — becomes live after you follow [docs/GITHUB_DEMO.md](docs/GITHUB_DEMO.md))*
> The demo is browser-only with fictional data. The real application is the PHP app in this repository.

| | |
|---|---|
| **Real application** | `app/`, `public/`, `database/`, `install/` → PHP + MySQL, authoritative product |
| **Static demo** | `demo/` → HTML/CSS/JS + localStorage, for GitHub Pages, never talks to a server |

## Screenshots
The repository ships without screenshots (they would be stale the moment the UI changes). Open the live demo, or run the app locally and capture your own into `docs/img/`.

## Features
- **Helpdesk** — tickets with auto references, 11 categories, 4 priorities, SLA targets with automatic escalation, assignment, public replies and internal notes, attachments, full history, satisfaction rating, resolve → confirm/reopen, links to assets, services and knowledge articles.
- **Assets** — 16 asset types, generated tags (`ITOMS-AST-000001`), serial/warranty/cost (DECIMAL), assignment, transfers, maintenance/repairs, disposal, QR labels, CSV export, full event history, optimistic locking.
- **Loans** — request → approve/reject → checkout (condition recorded) → return (inspection, damaged/lost reports) → inventory updated; overlap and double-booking prevention with row locks; overdue detection; printable receipts.
- **Knowledge base** — structured articles, categories, tags, drafts, review/publish workflow, versions, related articles, helpful/unhelpful feedback, IT-only visibility, safe Markdown (no stored XSS).
- **Uptime monitoring** — manual checks, token-authenticated external ingest, incidents with updates, auto open/recover, SSL expiry, uptime computed only from recorded checks, **SSRF protection**.
- **Platform** — 6 roles / 27 permissions with an editable matrix, audit log, 12 reports + CSV + print, notifications (in-app + optional SMTP via PHPMailer), light/dark themes, resumable backups + verified restore, installation wizard, PWA with offline queue and conflict-aware sync.

## Technology
PHP 8+ (PDO, sessions), MySQL/MariaDB (InnoDB, utf8mb4), HTML/CSS/vanilla JS (Fetch), Service Worker + IndexedDB, PHPMailer (vendored in `lib/`), QR generator (MIT, vendored). No build tools.

## Architecture
```
public/        web root: index.php (front controller), assets, install/, manifest, service worker
app/           Core (Router, Auth, Session, CSRF, Database…), Controllers, Services (business rules),
               Models, Middleware, Views (PHP templates), Helpers
config/        constants, permissions matrix, app config (+ generated local.php, git-ignored)
database/      schema.sql, seeds, migrations, demo_data.sql (sample data, never auto-loaded)
routes/        web.php, api.php   (each route lists its required permission)
storage/       logs, backups, private uploads, sessions (denied from the web)
tools/         migrate, restore, seed_demo (dev only), build_release.sh
demo/          the GitHub Pages demo       tests/   automated suites       docs/   guides
```
Request flow: `index.php` → security headers → session → `Router` (auth → permission → CSRF) → controller → service (transaction, validation, audit, notifications) → view.

## Install
- **Production / InfinityFree:** [docs/INFINITYFREE_DEPLOYMENT.md](docs/INFINITYFREE_DEPLOYMENT.md)
- **Local (XAMPP etc.):** [docs/INSTALLATION.md](docs/INSTALLATION.md) — create `itoms_database`, open `/public/install/`, choose your own admin password. **There are no default credentials.**
- Build the two release ZIPs yourself: `bash tools/build_release.sh`.

## Demo accounts (demo only!)
Password for all: `Demo@2026` — `demo-admin@itoms.local`, `demo-manager@…`, `demo-technician@…`, `demo-employee@…`, `demo-editor@…`, `demo-auditor@…`. Mock client-side logins in `demo/`; the real app never ships with accounts. (Local sample data from `tools/seed_demo.php` uses the same emails with password `Demo-Password-2026`, for development only.)

## Offline support
Installable PWA with a queue of drafts/notes/loan requests that syncs when you reconnect (UUID idempotency, version checks, conflicts surfaced, high-risk actions refused). It is browser storage, **not** an offline database. See [docs/OFFLINE_MODE.md](docs/OFFLINE_MODE.md).

## Security
CSRF, prepared statements, escaped output + CSP, Argon2id/bcrypt, throttled sign-in, server-side permission checks with 404 for foreign IDs, validated uploads outside the web root, SSRF guard, audit log. Details and limits: [docs/SECURITY.md](docs/SECURITY.md) · [policy](SECURITY.md).

## Honest limitations
- **Free hosting has no cron.** Uptime data exists only when someone runs a manual check or an external monitor posts results; ITOMS labels this everywhere and never presents manual checks as continuous monitoring.
- On InfinityFree, private code sits inside `htdocs/itoms_private` protected by `.htaccess` (verify it — deployment guide step 6). Outbound mail/HTTP and bot-protection may limit email, checks and ingest.
- Offline mode needs a prior online sign-in; it does not replicate the database.
- Not independently pen-tested; no 2FA yet.
- PDF export is not included (CSV and print-to-PDF from the browser are); no heavyweight PDF library was added on purpose.
- Verified here by automated tests, not by a real browser: service-worker caching, PWA installation and responsive layout. See [docs/TESTING.md](docs/TESTING.md) for the manual checks to do before go-live.

## Tests
384 PHP/HTTP integration checks + 62 demo checks + 14 offline-client checks. `php tests/run.php` — see [docs/TESTING.md](docs/TESTING.md) and the generated [docs/TEST_REPORT.md](docs/TEST_REPORT.md).

## Roadmap
Two-factor authentication · scheduled external monitor script/VPS agent · SLA business-hours calendars · asset depreciation · email-to-ticket · barcode scan · localisation · optional PDF export library.

## Docs
[Installation](docs/INSTALLATION.md) · [InfinityFree](docs/INFINITYFREE_DEPLOYMENT.md) · [User guide](docs/USER_GUIDE.md) · [Admin guide](docs/ADMIN_GUIDE.md) · [Database](docs/DATABASE.md) · [Security](docs/SECURITY.md) · [Offline](docs/OFFLINE_MODE.md) · [GitHub setup](docs/GITHUB_SETUP.md) · [GitHub demo](docs/GITHUB_DEMO.md) · [Backups](docs/BACKUP_RESTORATION.md) · [Troubleshooting](docs/TROUBLESHOOTING.md) · [Testing](docs/TESTING.md) · [Checklists](docs/CHECKLISTS.md)

Licence: MIT (see `LICENSE`; PHPMailer is LGPL-2.1).
