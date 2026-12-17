# Checklists

## Development checklist (status at release 1.0.0)
| Stage | Scope | Status |
|---|---|---|
| 1 | Foundation, schema (46 tables), auth, installer, roles/permissions, dashboard | ✅ done, tested |
| 2 | Helpdesk | ✅ |
| 3 | Assets | ✅ |
| 4 | Loans | ✅ |
| 5 | Knowledge base | ✅ |
| 6 | Uptime monitoring (manual + token ingest, SSRF guard) | ✅ |
| 7 | PWA, IndexedDB queue, sync | ✅ server + client logic tested; real-browser install/caching checks are manual |
| 8 | Integration, reports, notifications | ✅ |
| 9 | GitHub Pages demo | ✅ tested under a sub-path |
| 10 | Security, tests, docs | ✅ (no independent pen test) |
| 11 | InfinityFree package | ✅ built; installer run end-to-end from the package layout; Apache `.htaccess` behaviour must be verified on the real host |
| 12 | Final acceptance | see below |

## Final deployment checklist
- [ ] Database created on the host; credentials saved in a password manager
- [ ] `htdocs/` contents uploaded incl. hidden `.htaccess`; `index2.html` removed
- [ ] `/install/` completed, installer locked, `install/` folder deleted
- [ ] Private URLs return 403 (`/itoms_private/config/app.php`, `/itoms_private/storage/installed.lock`, `/itoms_private/database/schema.sql`)
- [ ] HTTPS certificate active; `FORCE_HTTPS` set to `true` in `itoms_private/config/local.php`
- [ ] Sign in as Super Admin; created real users; reviewed role matrix
- [ ] Org name and support email set; SMTP configured **or** consciously left off
- [ ] First backup created, verified, downloaded and stored off-site
- [ ] Restore rehearsed into a scratch database
- [ ] Monitoring: external monitor configured **or** team understands checks are manual
- [ ] PWA installed on a phone and offline drafting tested once
- [ ] Layout checked at 1280 / 820 / 390 px
- [ ] No demo data present (`SELECT COUNT(*) FROM users WHERE email LIKE '%@itoms.local'` = 0)
- [ ] GitHub repo contains no secrets (`git ls-files | grep -E "local.php|\.env$"` empty)
