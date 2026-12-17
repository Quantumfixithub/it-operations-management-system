# Backup and restoration

## Creating backups
*Admin → Backups → Start backup* (tick *Also archive uploaded attachments* if the `zip` extension exists). The database is dumped in short steps (about 10 s of work per request) and the page keeps asking for the next step, so large databases never depend on one long PHP request. If you close the tab, reload `Admin → Backups`; start a new backup if the old one stalled (unfinished parts are ignored).

Files are written to `storage/backups/` (blocked from the web, never linked publicly). Each backup records its size and SHA-256. **Verify** re-reads the file: checksum, gzip integrity, completion marker, table count. A tampered or truncated file fails verification.

The dump format is one SQL statement per line (`DROP TABLE IF EXISTS`, `CREATE TABLE`, batched `INSERT`) with `FOREIGN_KEY_CHECKS=0` at the top and the marker `-- ITOMS BACKUP COMPLETE` at the end.

## Where to keep copies
Download after each backup and keep at least one copy off the server (your computer, cloud storage). Free hosts can lose accounts without notice.

## Restoring — option 1: phpMyAdmin (works on InfinityFree)
1. *Admin → Backups → Download* the `.sql.gz` file.
2. phpMyAdmin → select the (empty or damaged) database → *Import* → choose the `.sql.gz` (phpMyAdmin reads gzip directly) → format SQL → Go.
3. Large file? Unzip it and import in parts, or ask the host to raise limits. The file is plain statements so splitting at line boundaries is safe (keep the first 4 and last 2 lines in the first/last part).
4. Restore the attachments: unzip `itoms-files-*.zip` into `itoms_private/storage/private_uploads/`.
5. Sign in with an account that existed at backup time.

## Restoring — option 2: command line (local/VPS)
```
php tools/restore.php storage/backups/itoms-db-20261217-101500-abc123.sql.gz
```
Type `RESTORE` to confirm (or add `--yes`). The tool streams the file, **drops and recreates every table**, and reports whether the completion marker was present. Set `RESTORE_DB_NAME=other_db` to restore into a different database first (recommended rehearsal).

## Proof it works
The test-suite (`tests/integration/integration_test.php`) takes a real backup through the web UI, verifies it, detects a tampered copy, restores it into a second database with `tools/restore.php`, and compares core table counts, password-hash round-trip and foreign-key count. Last result: see `docs/TEST_REPORT.md` ("Restored database has the same data…").

## Rehearse quarterly
Restore a recent backup into a scratch database and sign in. An untested backup is a hope, not a backup.
