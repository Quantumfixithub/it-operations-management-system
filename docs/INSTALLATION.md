# Installation

ITOMS needs PHP 8.0+ (with `pdo_mysql`, `mbstring`, `openssl`, `json`, gzip) and MySQL 5.7+/MariaDB 10.3+. Optional: `curl` (service checks, SMTP), `fileinfo`, `zip`, `gd` (only for the test-suite).

## A. Production (any shared host, e.g. InfinityFree)
Follow **INFINITYFREE_DEPLOYMENT.md**. Short version: upload `htdocs/` from the package, create an empty MySQL database, open `https://your-site/install/`, follow the wizard.

## B. Local development (XAMPP / MAMP / Laragon / plain PHP)
1. Install XAMPP (or PHP 8.2 + MariaDB). Start Apache and MySQL.
2. Put the repository in `C:\xampp\htdocs\itoms` (any folder works).
3. In phpMyAdmin create a database called **`itoms_database`** (collation `utf8mb4_unicode_ci`) and, ideally, a user for it.
4. Open `http://localhost/itoms/public/install/`. The wizard checks requirements, asks for the database details (host `localhost`, name `itoms_database`, user `root`, empty password on a default XAMPP), creates the tables and asks you to choose the Super Admin e-mail and password.
5. Optional sample data (never in production): `php tools/seed_demo.php` fills a local database with fictional users, tickets, assets, loans, articles and services. Every sample user has the password `Demo-Password-2026`. `database/demo_data.sql` holds the same data as plain SQL.
6. No Apache? `php -S 127.0.0.1:8099 -t public public/index.php` works for quick tests (the app detects the sub-path automatically).

### Command-line alternative
```
mysql -u root -e "CREATE DATABASE itoms_database CHARACTER SET utf8mb4"
php -r 'define("ITOMS_ROOT",getcwd()); require "app/bootstrap.php"; ...'   # or just use the web wizard
```
The wizard is the supported path; it writes `config/local.php` (git-ignored) and `storage/installed.lock`.

## What the wizard does
Welcome → requirement and extension checks → database details + connection test → creates 46 tables, seeds roles/permissions/categories (no demo records) → organisation + Super Admin (you choose the password; there are no defaults) → verification → writes `storage/installed.lock`. After that `/install/` answers 403.

## Email (optional)
Edit `config/local.php` (on InfinityFree: `itoms_private/config/local.php`):
```php
'MAIL_ENABLED' => true, 'SMTP_HOST' => 'smtp.example.com', 'SMTP_PORT' => 587, 'SMTP_SECURE' => 'tls',
'SMTP_USER' => 'user', 'SMTP_PASS' => 'secret', 'MAIL_FROM' => 'itoms@example.com',
```
Then *Admin → System settings → Send test email to me*. Free hosts frequently block outbound SMTP; if the test fails, the delivery log on that page shows why. In-app notifications keep working regardless. Credentials are never stored in the database or logs.

## Recovery / reinstall
- Forgot the only Super Admin password and no email: with file access, delete `storage/installed.lock`, run the wizard again on the **same** database (existing tables are kept) and create a new administrator, or update `password_hash` in phpMyAdmin using a hash from `php -r 'echo password_hash("NewPassw0rd!", PASSWORD_BCRYPT);'`.
- Never leave `installed.lock` deleted; re-create it (any content) or finish the wizard.

## Upgrading
Replace the application files (keep `config/local.php`, `storage/`), then apply new SQL from `database/migrations/` with `php tools/migrate.php` (CLI) or phpMyAdmin.
