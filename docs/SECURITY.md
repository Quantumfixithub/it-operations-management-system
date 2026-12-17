# Security

## Controls implemented (and where)
| Area | Control | Code |
|---|---|---|
| Passwords | Argon2id when PHP supports it, otherwise bcrypt cost 12; policy ≥10 chars with letters + digits; automatic rehash | `Auth::hash`, `Auth::passwordProblem` |
| Login | 5 failures per email / 25 per IP in 15 min → temporary lock; identical error for unknown email and bad password; constant-time verify; session ID regenerated on login | `Auth::attempt` |
| Sessions | HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, idle timeout (default 60 min), server-side revocation (suspension / password change signs the user out everywhere) | `Session`, `Auth::user` |
| CSRF | Per-session token required on every POST and on `/api/sync` (header) | `CsrfMiddleware`, `CSRF` |
| Authorisation | Every route declares a permission, checked by `PermissionMiddleware` on the server. Record-level checks (own tickets, own loans, internal notes) are repeated in services. Foreign IDs return 404 (no probing). | `Router`, `TicketService::canView`, `LoanController::load` |
| SQL injection | PDO prepared statements everywhere, emulation off; identifiers come from code, never input | `Database` |
| XSS | All output escaped with `e()`; Markdown is escaped *first*, then a small whitelist is rendered; only http(s) links; strict CSP (`script-src 'self'`, no inline scripts) | `md()`, `index.php` |
| Uploads | Allow-list of extensions, MIME sniffing with `finfo`, extension/content must agree, image decoded, 4 MB cap, random file name, stored outside `public/`, served only through an authorised route with `nosniff` + sandbox CSP | `Uploads` |
| SSRF | Only http(s) on ports 80/443/8080/8443; hostname resolved and **every** address must be public (private, loopback, link-local, CGNAT, multicast, IPv6 ULA and IPv4-mapped blocked); the validated IP is pinned into cURL (defeats DNS rebinding); redirects are followed manually and re-validated | `UrlGuard`, `MonitoringService::check` |
| Monitoring ingest | Per-service random token (stored as SHA-256), constant response for bad tokens, 1 result / 20 s rate limit, strict JSON validation | `MonitoringController::ingest` |
| Offline sync | Server re-applies each operation through the normal services with the normal permission checks; idempotent by UUID; high-risk operations are rejected from the queue; conflicts are reported, never overwritten | `SyncService` |
| Secrets | `config/local.php` is generated at install, git-ignored, mode 0640; SMTP password never written to logs or the database | installer, `EmailService` |
| Errors | Exceptions are logged, users see a generic page; `display_errors` is off | `bootstrap.php` |
| Transport | `FORCE_HTTPS` option redirects to HTTPS and sends HSTS | `index.php` |
| Headers | nosniff, X-Frame-Options DENY, Referrer-Policy, Permissions-Policy, CSP | `index.php` |
| Audit | Logins (success/failure), denials, CRUD on every module, exports, backups, role changes | `AuditService` |
| CSV export | Cells starting with `= + - @` are prefixed with `'` (formula injection) | `Response::csv` |
| Files at rest | `.htaccess` deny rules on every private folder; private code lives in `itoms_private/` on InfinityFree | see `docs/INFINITYFREE_DEPLOYMENT.md` |

## Known limitations (be honest with your users)
- **InfinityFree cannot place code outside `htdocs`.** ITOMS relies on `.htaccess` deny rules there. Verify them after deploying (see the checklist): `https://your-site/itoms_private/config/app.php` must return 403.
- Free hosting often has no outbound SMTP. Email is optional; in-app notifications always work.
- `X-Forwarded-Proto` is trusted for HTTPS detection; do not expose the app directly behind an untrusted proxy.
- Login throttling is per email and per IP; a determined distributed attack needs a WAF in front.
- The offline cache lives in the browser. Anyone with access to an unlocked, signed-in browser profile can read what was cached. Use device encryption; ITOMS clears cached reference data on sign-out.
- No two-factor authentication yet (roadmap).
- No automated penetration test has been performed. The test-suite exercises SQLi, XSS, CSRF, IDOR, upload and permission cases (see `docs/TEST_REPORT.md`), which is not a substitute for an independent review.
