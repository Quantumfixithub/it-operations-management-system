# The interactive demo (GitHub Pages)

`/demo` is a separate, fully static product demonstration: HTML, CSS and vanilla JavaScript with `localStorage`. It has **no PHP, MySQL, Node or build step** and never contacts the production application. Data is fictional and lives in the visitor's browser (*Settings → Reset demo data* restores it). Every page shows: "DEMO ENVIRONMENT — Sample data only. Changes are stored locally and do not affect the production application."

## Publish it (choose one)
### A. GitHub Actions (included)
1. Push the repository (GITHUB_SETUP.md).
2. Repository → **Settings → Pages → Build and deployment → Source: GitHub Actions**.
3. Push to `main` (or run *Actions → Deploy demo to GitHub Pages → Run workflow*). The workflow `.github/workflows/pages.yml` uploads only the `demo/` folder.
4. Your demo URL: `https://YOUR-USERNAME.github.io/it-operations-management-system/`

### B. Branch + folder (no Actions)
Settings → Pages → Source: *Deploy from a branch* → `main` → folder `/ (root)`. The URL is then `https://YOUR-USERNAME.github.io/it-operations-management-system/demo/`. (GitHub only offers `/` or `/docs` as folders, so option A is cleaner.)

## Sub-path safe
Everything uses relative paths, so it works under `/it-operations-management-system/`. `tests/integration/demo.test.js` serves the demo under exactly that sub-path and drives it with jsdom.

## Accounts
All use the password `Demo@2026` — `demo-admin@`, `demo-manager@`, `demo-technician@`, `demo-employee@`, `demo-editor@`, `demo-auditor@` + `itoms.local`. This is mock client-side login for demonstration only. It is **not** security and it is not how the real application authenticates.

## What the demo covers
Landing page; role login; dashboard with live charts; Helpdesk (create, assign, change status, comment/internal notes, link asset/article, confirm/reopen, search/filter); Assets (register, edit, status change, assign, QR label, dispose, history, CSV); Loans (request, approve/reject, checkout, return with condition/damage, overdue, receipt); Knowledge (write, edit, submit, publish, search, tags, feedback, safe Markdown); Monitoring (add site with SSRF-style URL rules, simulated checks/outages, incidents and updates, uptime from records); Reports + CSV; Users, Audit log, Notifications, Settings (theme, notification preferences, reset). It installs as a PWA and works offline after the first visit.

## Differences from the real app
The demo simulates the server in the browser: no real authentication, no real network checks, no email, no persistence beyond one browser. Permissions are enforced client-side for illustration only; in the real application they are enforced by PHP on every request.
