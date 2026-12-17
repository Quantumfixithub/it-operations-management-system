# Administrator guide

## Roles
Super Admin (everything) · IT Manager · IT Technician · Employee · Knowledge Editor · Auditor (read-only). Open *Roles & departments* to see the matrix; only a Super Admin can edit it. Changes apply immediately because permissions are checked on the server per request. The system refuses to remove or suspend the last Super Admin.

Default permissions: `config/permissions.php` (used only at install).

## Users
*Users → Add user*: name, email, temporary password (≥10 chars, letters+digits), roles. *Suspend* signs the person out at once. Editing a user with a new password signs all their devices out. Share temporary passwords through a secure channel and ask people to change them in *My settings*.

## Daily operations
- **Unassigned tickets** appear on the dashboard; assign from the ticket page.
- **SLA:** targets per priority (Critical 15 min / 4 h, High 1 h / 24 h, Medium 4 h / 48 h, Low 8 h / 72 h response/resolution). Overdue tickets are escalated one priority level, flagged, and the assigners are notified. This runs lazily when staff open the helpdesk/dashboard (no cron on free hosting).
- **Loans:** overdue detection runs when loan pages/dashboard are opened.
- **Assets:** register with serial, cost, warranty; print the QR label; the dashboard counts warranties ending within 60 days.
- **Knowledge:** reviewers get a notification when an article is submitted.

## Monitoring
Add a service (public http/https URL). *Run manual check* records one result. For continuous coverage create a token on the service page and have an external monitor POST JSON to `/api/monitoring/ingest` (see the page for a ready-made curl). If the host strips the `Authorization` header, send `X-ITOMS-Token: <token>` instead. Uptime % = recorded checks that were not "down" ÷ recorded checks in the window; no checks means "no data", never 100 %.

## Backups
*Admin → Backups*: **Start backup** (optionally with attachments), wait for the progress bar (resumable; reload to continue), **Verify**, **Download**, and store a copy elsewhere. Restore: BACKUP_RESTORATION.md.

## Audit
*Audit log* lists sign-ins, denials and changes with IP. Auditors can read it but not change anything.

## Email
SMTP is configured in `config/local.php` (docs/INSTALLATION.md). *System settings* shows status, sends a test and lists the last deliveries (no secrets).
