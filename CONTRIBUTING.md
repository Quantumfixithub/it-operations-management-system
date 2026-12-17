# Contributing

1. Fork, then create a branch: `git checkout -b feature/short-name`.
2. Set up locally (see `docs/INSTALLATION.md`, "Local development"), run `php tools/seed_demo.php` for sample data.
3. Keep to the stack: plain PHP 8, MySQL/MariaDB, vanilla JavaScript. No frameworks, no build tools, no Composer requirement on the server.
4. Every state-changing route needs: a permission in `routes/web.php`, CSRF (automatic for POST), server-side validation, prepared statements, and an audit entry.
5. Add or update tests, then run:
   ```
   php tests/run.php
   NODE_PATH=/path/to/node_modules node tests/integration/demo.test.js
   NODE_PATH=/path/to/node_modules node tests/offline/queue.test.js
   ```
6. Commit with a meaningful message (`helpdesk: refuse resolve without notes`) and open a pull request.

Security issues: do not open a public issue; see `SECURITY.md`.
