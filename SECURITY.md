# Security policy

## Reporting a vulnerability
Please report privately (GitHub → Security → "Report a vulnerability", or email the maintainer address in the repository profile). Do not post exploits in public issues. Expect an acknowledgement within a few days.

## What ITOMS does
See `docs/SECURITY.md` for the full list of controls and known limitations.

## Never commit secrets
`config/local.php`, `.env`, backups and uploads are git-ignored. If you committed a secret by mistake, rotate it immediately — deleting the commit is not enough.
