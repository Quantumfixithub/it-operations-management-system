# Test report

Generated 2026-12-17T09:09:01+00:00 by `php tests/run.php`.

**Passed 384 · Failed 0 · Skipped 0**

## Authentication

| Result | Test | Note |
|---|---|---|
| PASS | Login page renders with CSRF token |  |
| PASS | Invalid password is rejected (redirect back to /login) |  |
| PASS | Invalid login shows a generic error |  |
| PASS | Unknown email gives the same generic error (no user enumeration) |  |
| PASS | Valid login redirects to dashboard | / |
| PASS | Dashboard loads after login |  |
| PASS | Last login time recorded |  |
| PASS | Logout ends the session (dashboard redirects to login) |  |
| PASS | Unauthenticated access to /tickets redirects to login |  |
| PASS | Unauthenticated API call returns 401 JSON |  |
| PASS | Rate limiting locks an email after 5 failures |  |
| PASS | Suspended account cannot sign in |  |
| PASS | Employee session works before suspension |  |
| PASS | Suspending a user kills their live session |  |
| PASS | Password reset request accepted |  |
| PASS | Reset token stored only as a hash (64 hex) |  |
| PASS | Valid reset link shows the form |  |
| PASS | Weak password is refused on reset |  |
| PASS | Reset with a strong password succeeds |  |
| PASS | Reset token is single-use |  |
| PASS | Expired reset token is rejected |  |
| PASS | Session valid before backdating |  |
| PASS | Idle session expires after the configured lifetime |  |
| PASS | Passwords stored with Argon2id or bcrypt |  |

## Helpdesk

| Result | Test | Note |
|---|---|---|
| PASS | Employee can open the new-ticket form |  |
| PASS | Creating a ticket redirects to its page | /tickets/35 |
| PASS | Ticket reference generated (TKT-YYYY-######) |  |
| PASS | Ticket enters the queue as Open and unassigned |  |
| PASS | SLA record created from the priority |  |
| PASS | Ticket creation recorded in history |  |
| PASS | Ticket description is HTML-escaped (no stored XSS) |  |
| PASS | Same client UUID does not create a duplicate ticket |  |
| PASS | Manager sees assign controls |  |
| PASS | Manager can assign a ticket (status becomes Assigned) |  |
| PASS | Assignee received an in-app notification |  |
| PASS | Employee cannot assign tickets (403) |  |
| PASS | Technician without tickets.assign cannot assign (403) |  |
| PASS | Technician can move ticket to In Progress |  |
| PASS | Stale version is rejected (optimistic concurrency) |  |
| PASS | Resolving without notes is refused |  |
| PASS | Technician cannot close a ticket (needs tickets.close) |  |
| PASS | Requester can comment |  |
| PASS | Internal notes are hidden from the requester |  |
| PASS | Internal notes are visible to technicians |  |
| PASS | Employee cannot force an internal note |  |
| PASS | Screenshot upload accepted |  |
| PASS | Stored under a random name outside the web root |  |
| PASS | Requester can download their attachment |  |
| PASS | Other employee cannot download it (IDOR blocked, 404) |  |
| PASS | PHP file upload is rejected |  |
| PASS | Disguised file (.png extension, PHP content) is rejected |  |
| PASS | Technician can resolve with notes |  |
| PASS | Requester is asked to confirm resolution |  |
| PASS | Another user cannot confirm (404) |  |
| PASS | Requester confirmation closes the ticket and stores feedback |  |
| PASS | Comments on a closed ticket are refused |  |
| PASS | Requester can reopen a resolved ticket |  |
| PASS | Employees cannot open other people's tickets (404) |  |
| PASS | Employee list shows own tickets only |  |
| PASS | Search finds the ticket for staff |  |
| PASS | Filtering by priority/status works |  |
| PASS | Ticket list paginates |  |
| PASS | Tickets can be linked to an asset, service and article |  |
| PASS | Overdue ticket is escalated automatically (medium → high) |  |

## Assets

| Result | Test | Note |
|---|---|---|
| PASS | Manager can open the register form |  |
| PASS | Registering an asset redirects to it |  |
| PASS | Asset tag generated (ITOMS-AST-######) |  |
| PASS | Cost stored as DECIMAL exactly |  |
| PASS | New assets start as Available |  |
| PASS | Creation is in the asset history |  |
| PASS | Duplicate serial numbers are refused |  |
| PASS | Employees have no access to the asset module (403) |  |
| PASS | Employee cannot register assets (403) |  |
| PASS | Auditor can view assets |  |
| PASS | Auditor cannot open the register form (read-only) |  |
| PASS | Editing saves and bumps the version |  |
| PASS | Stale edit is rejected |  |
| PASS | Technician can assign to an employee |  |
| PASS | Cannot assign an already-assigned asset (conflict prevented) |  |
| PASS | Assignment recorded in transfers and history |  |
| PASS | Transfer updates location and logs it |  |
| PASS | Maintenance record saved and asset marked Under Maintenance |  |
| PASS | Finishing maintenance returns it to the holder (Assigned) |  |
| PASS | Technician cannot dispose assets (403) |  |
| PASS | Disposal needs the typed DISPOSE confirmation |  |
| PASS | Manager can dispose with confirmation (record + status) |  |
| PASS | Disposed assets cannot be assigned |  |
| PASS | An asset that is On Loan cannot be disposed |  |
| PASS | Search by serial number finds the asset |  |
| PASS | Status filter works |  |
| PASS | CSV export downloads |  |
| PASS | Auditor can export (read-only permission) |  |
| PASS | QR label page renders |  |

## Equipment loans

| Result | Test | Note |
|---|---|---|
| PASS | Employee can open the request form |  |
| PASS | Submitting a request redirects to it |  |
| PASS | Loan reference generated and status Pending |  |
| PASS | Return date before start date is refused |  |
| PASS | Damaged equipment cannot be requested |  |
| PASS | Request without items is refused |  |
| PASS | A rival pending request is allowed (approval decides) |  |
| PASS | Employee cannot approve (403) |  |
| PASS | Technician cannot approve (403) |  |
| PASS | Other employees cannot view someone else's loan (404) |  |
| PASS | Manager approves the request |  |
| PASS | Conflicting overlapping loan cannot be approved for the same asset |  |
| PASS | Manager can reject a request |  |
| PASS | A decided request cannot be decided again |  |
| PASS | Employee cannot check out equipment (403) |  |
| PASS | Technician checks out: loan Checked out, asset On Loan |  |
| PASS | Condition before checkout recorded |  |
| PASS | Item that is out on loan cannot be double-booked for overlapping dates |  |
| PASS | Cannot check out twice |  |
| PASS | Printable receipt available after checkout |  |
| PASS | Second checkout of the same asset is blocked by status check under row lock | TEST race laptop is On Loan and cannot be checked out. |
| PASS | Return: loan Returned, asset Available with new condition |  |
| PASS | Condition after return and actual return date recorded |  |
| PASS | Damaged return marks the asset Damaged and keeps the report |  |
| PASS | Overdue loans are flagged automatically |  |
| PASS | Overdue loan notified the borrower |  |
| PASS | Requester can cancel a pending request |  |
| PASS | Auditor sees all loans (read-only) |  |
| PASS | Auditor cannot decide loans (403) |  |

## Knowledge base

| Result | Test | Note |
|---|---|---|
| PASS | Editor can open the article form |  |
| PASS | Saving creates a draft |  |
| PASS | New articles are drafts at version 1 |  |
| PASS | A version snapshot is stored |  |
| PASS | Tags are normalised and attached |  |
| PASS | Drafts are invisible to employees (404) |  |
| PASS | Drafts do not appear in employee search |  |
| PASS | Markdown renders bold and list |  |
| PASS | Raw HTML/script is escaped (no stored XSS) |  |
| PASS | javascript: links are not turned into links |  |
| PASS | https links open safely (noopener) |  |
| PASS | Editor with publish rights... (editor role has knowledge.publish) can publish |  |
| PASS | Published article is visible to employees |  |
| PASS | Search finds the published article |  |
| PASS | Tag filter works |  |
| PASS | Category filter works |  |
| PASS | Employee cannot edit articles (403) |  |
| PASS | Employee cannot archive (403) |  |
| PASS | Technician without publish rights cannot archive (setStatus refuses) |  |
| PASS | Editing bumps the version and stores history |  |
| PASS | Stale article edit is rejected |  |
| PASS | Technician can write articles |  |
| PASS | Author without publish permission cannot self-publish |  |
| PASS | Author can submit for review |  |
| PASS | Reviewers are notified |  |
| PASS | Manager approves and publishes |  |
| PASS | IT-staff-only article is hidden from employees (404) |  |
| PASS | IT-staff-only article is readable by technicians |  |
| PASS | IT-only articles are absent from the employee list |  |
| PASS | Feedback is stored once per user and can be changed |  |
| PASS | Auditor cannot write articles (403) |  |
| PASS | Version history visible to writers |  |
| PASS | Publisher can archive |  |
| PASS | Archived articles disappear for employees |  |

## Monitoring

| Result | Test | Note |
|---|---|---|
| PASS | SSRF guard blocks http://127.0.0.1/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://localhost/ | Local hostnames are not allowed. |
| PASS | SSRF guard blocks http://10.0.0.5/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://192.168.1.1/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://172.16.0.1/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://169.254.169.254/latest/meta-data/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://[::1]/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://0.0.0.0/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://100.64.0.1/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks file:///etc/passwd | Not a valid URL. |
| PASS | SSRF guard blocks ftp://example.com/ | Only http and https URLs are allowed. |
| PASS | SSRF guard blocks http://user:pw@example.com/ | URLs with embedded credentials are not allowed. |
| PASS | SSRF guard blocks http://example.com:22/ | Port 22 is not allowed (use 80, 443, 8080 or 8443). |
| PASS | SSRF guard blocks http://printer.local/ | Local hostnames are not allowed. |
| PASS | SSRF guard blocks http://[fd00::1]/ | Hostname resolves to a private or reserved address. |
| PASS | SSRF guard blocks http://[::ffff:127.0.0.1]/ | Hostname resolves to a private or reserved address. |
| PASS | isPublic accepts a public IPv4 |  |
| PASS | isPublic rejects 172.31.255.255 |  |
| PASS | Registering a private-network URL is refused |  |
| PASS | Cloud metadata address is refused |  |
| PASS | Registering a public service works |  |
| PASS | Employee cannot run checks (403) |  |
| PASS | Manual check records HTTP code, response time and source=manual | {"id":375,"service_id":18,"checked_at":"2026-12-17 09:08:46","state":"operational","http_status":200,"response_ms":179,"error":null,"source":"manual"} |
| PASS | A failed check opens an incident automatically |  |
| PASS | Failure recorded with its error text |  |
| PASS | Repeated failures do not open duplicate incidents |  |
| PASS | Service state shows Down |  |
| PASS | A successful check resolves the incident (recovery recorded) |  |
| PASS | Uptime % is computed from recorded checks only (4 checks, 2 down = 50%) | {"checks":4,"percent":50,"avg_ms":135,"first":"2026-12-17 09:08:46","last":"2026-12-17 09:08:46","days":30} |
| PASS | Degraded counts as available (3 of 5 = 60%) |  |
| PASS | A service with no checks reports no percentage (never fakes 100%) |  |
| PASS | Incident updates can be posted |  |
| PASS | Resolving sets the resolved time |  |
| PASS | Employees can read status pages |  |
| PASS | ...but see no manage controls |  |
| PASS | Status page states it is not continuous monitoring |  |
| PASS | Token generated, shown once, stored hashed |  |
| PASS | Ingest without a token is rejected (401) |  |
| PASS | Ingest with a wrong token is rejected (401) |  |
| PASS | Ingest with a valid token is accepted and stored as source=external |  |
| PASS | Ingest is rate limited (429) |  |
| PASS | Ingest validates the state value (422) |  |
| PASS | Monitoring can be disabled |  |
| PASS | Service can be deleted (history cascades) |  |

## Offline / PWA / sync (server side)

| Result | Test | Note |
|---|---|---|
| PASS | manifest.json is valid and installable (name, start_url, standalone, icons ≥192 and ≥512) |  |
| PASS | Every manifest icon file exists | [] |
| PASS | Every precached shell file exists | [] |
| PASS | Service worker never caches API, attachments or backups |  |
| PASS | Service worker only handles GET requests |  |
| PASS | Offline fallback page exists |  |
| PASS | Service worker is served as JavaScript |  |
| PASS | Manifest is served |  |
| PASS | Pages link the manifest and register offline.js |  |
| PASS | Pages show the OFFLINE banner element |  |
| PASS | Sync centre page renders |  |
| PASS | Session endpoint gives a CSRF token for the sync client |  |
| PASS | Bootstrap returns the caller's tickets only |  |
| PASS | Bootstrap omits IT-staff-only articles for employees |  |
| PASS | Bootstrap contains no password hashes or tokens |  |
| PASS | Technicians receive IT-only articles |  |
| PASS | Offline article HTML is sanitised server-side |  |
| PASS | Queued ticket is applied by the server and gets a reference | {"ok":true,"results":[{"uuid":"3c88d176-6d62-45a9-bfc9-21c7ff3d6ecc","status":"applied","ref":"TKT-2026-000038","message":"Ticket created."}]} |
| PASS | Replaying the same operation UUID is detected as a duplicate (no second ticket) |  |
| PASS | High-risk operations (approve, dispose, role change) are refused from the queue |  |
| PASS | Malformed operation IDs are rejected |  |
| PASS | Invalid payloads are rejected by server validation |  |
| PASS | A note for a ticket that was closed meanwhile is reported as a CONFLICT, not silently applied |  |
| PASS | Queued notes cannot target tickets the user may not see |  |
| PASS | A stale ticket update (older base_version) is a CONFLICT and does not overwrite newer data |  |
| PASS | Resolving/closing is not allowed from the offline queue |  |
| PASS | A current-version update is applied |  |
| PASS | Offline loan request is submitted as Pending (approval still needs a live manager) |  |
| PASS | Sync endpoint requires an authenticated session |  |
| PASS | Sync endpoint requires the CSRF token (419) |  |
| PASS | Sync operations are audited in sync_operations with device id |  |
| PASS | Client uses UUIDs for operations |  |
| PASS | Client does not store passwords or session tokens |  |
| PASS | Client removes a queued item only after the server confirms it |  |
| PASS | Client keeps conflicting items for the user instead of discarding them |  |
| PASS | Background Sync is optional (feature-detected) |  |
| PASS | Foreground sync starts on the online event |  |

## Security

| Result | Test | Note |
|---|---|---|
| PASS | SQL injection payloads in /tickets?q=... cause no error and leak nothing |  |
| PASS | SQL injection payloads in /assets?q=... cause no error and leak nothing |  |
| PASS | SQL injection payloads in /knowledge?q=... cause no error and leak nothing |  |
| PASS | SQL injection payloads in /users?q=... cause no error and leak nothing |  |
| PASS | SQL injection payloads in /loans?q=... cause no error and leak nothing |  |
| PASS | SQL injection payloads in /audit?q=... cause no error and leak nothing |  |
| PASS | users table still exists after injection attempts |  |
| PASS | Injection through enum filter is ignored safely |  |
| PASS | Injection through numeric filter is cast safely |  |
| PASS | Reflected XSS in search box is escaped |  |
| PASS | Reflected XSS escaped on assets |  |
| PASS | Stored XSS in ticket subject/description is escaped |  |
| PASS | Stored XSS is escaped in list views too |  |
| PASS | POST without a CSRF token is rejected (419) |  |
| PASS | POST with a wrong CSRF token is rejected |  |
| PASS | A CSRF token from another session is rejected |  |
| PASS | Logout also requires CSRF |  |
| PASS | IDOR: employee cannot read another employee's ticket by ID |  |
| PASS | IDOR: cannot comment on another employee's ticket |  |
| PASS | IDOR: cannot read another employee's loan |  |
| PASS | IDOR: cannot cancel another employee's loan |  |
| PASS | Missing attachment returns 404 |  |
| PASS | Non-numeric IDs do not crash (404) |  |
| PASS | Role matrix: employee GET /users → 403 | got 403 |
| PASS | Role matrix: employee GET /roles → 403 | got 403 |
| PASS | Role matrix: employee GET /admin/backups → 403 | got 403 |
| PASS | Role matrix: employee GET /admin/settings → 403 | got 403 |
| PASS | Role matrix: employee GET /audit → 403 | got 403 |
| PASS | Role matrix: employee GET /reports → 403 | got 403 |
| PASS | Role matrix: employee GET /assets → 403 | got 403 |
| PASS | Role matrix: technician GET /users → 403 | got 403 |
| PASS | Role matrix: technician GET /admin/backups → 403 | got 403 |
| PASS | Role matrix: technician GET /reports → 403 | got 403 |
| PASS | Role matrix: technician GET /audit → 403 | got 403 |
| PASS | Role matrix: manager GET /users → 403 | got 403 |
| PASS | Role matrix: manager GET /admin/backups → 403 | got 403 |
| PASS | Role matrix: manager GET /admin/settings → 403 | got 403 |
| PASS | Role matrix: manager GET /reports → 200 | got 200 |
| PASS | Role matrix: manager GET /audit → 200 | got 200 |
| PASS | Role matrix: auditor GET /reports → 200 | got 200 |
| PASS | Role matrix: auditor GET /audit → 200 | got 200 |
| PASS | Role matrix: auditor GET /users → 403 | got 403 |
| PASS | Role matrix: auditor GET /tickets/new → 403 | got 403 |
| PASS | Role matrix: auditor GET /admin/backups → 403 | got 403 |
| PASS | Role matrix: editor GET /knowledge/new → 200 | got 200 |
| PASS | Role matrix: editor GET /assets → 403 | got 403 |
| PASS | Role matrix: editor GET /monitoring → 403 | got 403 |
| PASS | Role matrix: admin GET /users → 200 | got 200 |
| PASS | Role matrix: admin GET /admin/backups → 200 | got 200 |
| PASS | Role matrix: admin GET /admin/settings → 200 | got 200 |
| PASS | Role matrix: admin GET /roles → 200 | got 200 |
| PASS | Auditor is read-only: cannot create tickets (403) |  |
| PASS | Employee cannot suspend users (403) |  |
| PASS | Employee cannot change role permissions (403) |  |
| PASS | Only Super Admin can save the role matrix (manager gets 403) |  |
| PASS | Technician cannot edit users (403) |  |
| PASS | Admin cannot suspend their own account |  |
| PASS | Upload validation: .php refused |  |
| PASS | Upload validation: double extension with PHP content refused |  |
| PASS | Upload validation: oversize file refused |  |
| PASS | Upload validation: SVG (script vector) refused |  |
| PASS | Upload folder is outside public/ (storage/private_uploads) |  |
| PASS | Session cookie is HttpOnly |  |
| PASS | Security headers present (nosniff, frame deny, CSP, referrer) |  |
| PASS | CSP blocks inline scripts (script-src self) |  |
| PASS | No inline <script> blocks in rendered pages (CSP-safe) |  |
| PASS | Session ID is regenerated on login (no fixation) |  |
| PASS | Stack traces / DB details never shown to users |  |
| PASS | Passwords are hashed (no plaintext in DB) |  |
| PASS | Weak passwords are refused by policy |  |
| PASS | config/local.php and .env are git-ignored |  |
| PASS | No hardcoded credentials in source files | ./.github/workflows/tests.yml ./docs/INSTALLATION.md  |
| PASS | Security-relevant events are written to the audit log |  |
| PASS | Denied access attempts are audit-logged |  |
| PASS | Login redirect stays on-site |  |

## Integration

| Result | Test | Note |
|---|---|---|
| PASS | Dashboard "IT assets" equals the database count |  |
| PASS | Dashboard "Open tickets" equals the database count |  |
| PASS | Dashboard "Critical tickets" equals the database count |  |
| PASS | Dashboard "Unassigned tickets" equals the database count |  |
| PASS | Dashboard "Active loans" equals the database count |  |
| PASS | Dashboard "Services down" equals the database count |  |
| PASS | Dashboard "Employees" equals the database count |  |
| PASS | Dashboard "Under maintenance" equals the database count |  |
| PASS | Dashboard draws charts from live data (6 chart containers for admin) |  |
| PASS | Employee dashboard hides staff widgets (no asset/user counts) |  |
| PASS | Employee dashboard shows only their own ticket count |  |
| PASS | Auditor dashboard is read-only (no "New ticket" button) |  |
| PASS | Sidebar hides modules the role cannot use |  |
| PASS | Asset page lists tickets linked to it |  |
| PASS | Knowledge article shows tickets that used it |  |
| PASS | Ticket page links to its knowledge article |  |
| PASS | A checked-out loan has its asset On Loan (workflows connected) |  |
| PASS | Asset history shows the loan checkout event |  |
| PASS | Report 'tickets' renders |  |
| PASS | Report 'workload' renders |  |
| PASS | Report 'resolution' renders |  |
| PASS | Report 'inventory' renders |  |
| PASS | Report 'assignments' renders |  |
| PASS | Report 'maintenance' renders |  |
| PASS | Report 'warranty' renders |  |
| PASS | Report 'loans' renders |  |
| PASS | Report 'overdue' renders |  |
| PASS | Report 'damage' renders |  |
| PASS | Report 'uptime' renders |  |
| PASS | Report 'incidents' renders |  |
| PASS | Manager can see the user-activity report (has audit.view) |  |
| PASS | Employees cannot open reports (403) |  |
| PASS | Report CSV export works |  |
| PASS | Unknown report returns 404 |  |
| PASS | CSV export neutralises spreadsheet formula injection |  |
| PASS | Audit log lists and filters recent actions |  |
| PASS | Auditor can read the audit log |  |
| PASS | Audit entries carry user and IP |  |
| PASS | Notifications page renders |  |
| PASS | Mark-all-read clears unread notifications |  |
| PASS | Preferences saved (theme dark, email notifications off) |  |
| PASS | Email is skipped (not fatal) when SMTP is not configured and the attempt is logged |  |
| PASS | Email log never contains SMTP passwords |  |
| PASS | Creating a user with a weak password is refused |  |
| PASS | Admin can create a user |  |
| PASS | New user can sign in and gets Employee permissions only |  |
| PASS | Admin can suspend a user |  |
| PASS | Suspended user is signed out immediately |  |
| PASS | Admin can reactivate a user |  |
| PASS | The last Super Admin cannot be demoted |  |
| PASS | Granting reports.view to Employee via the matrix takes effect server-side |  |
| PASS | Removing the permission revokes access again (403) |  |
| PASS | Starting a backup redirects to the progress runner |  |
| PASS | Backup runs to completion in resumable steps | {"done":true,"pct":100,"backup_id":15,"file":"itoms-db-20261217-090900-4728d2.sql.gz","rows":3398} |
| PASS | Backup file is stored in private storage (not under public/) |  |
| PASS | Backup verification passes (checksum, gzip, completion marker) |  |
| PASS | Admin can download a backup |  |
| PASS | Employee cannot download backups (403) |  |
| PASS | Backups are not reachable by URL (public visitors get 404/redirect) |  |
| PASS | Anonymous visitors cannot download backups |  |
| PASS | Files archive verifies |  |
| PASS | A modified backup fails verification |  |
| PASS | Backups can be deleted |  |
| PASS | Restore tool imports the backup into an empty database | Restored 146 statements. Backup was complete. |
| PASS | Restored database has the same data (row counts match for core tables) |  |
| PASS | Restored users can still authenticate (hash round-trips) |  |
| PASS | Restored schema keeps foreign keys |  |
| PASS | Installer refuses to run once installed.lock exists |  |
| PASS | Install lock lives in storage/, outside public/ |  |
| PASS | Viewport meta + mobile menu button present (responsive shell) |  |
| PASS | CSS has tablet/mobile breakpoints and print styles |  |
| PASS | Dark theme variables exist |  |
