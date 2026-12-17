# Database

MySQL 5.7+/MariaDB 10.3+, InnoDB, `utf8mb4`, UTC timestamps (the connection sets `time_zone='+00:00'`), `DECIMAL(12,2)` for money. Source of truth: `database/schema.sql` (baseline, schema version 1). Reference data: `database/seeds/BaseSeeder.php`. Sample data: `database/demo_data.sql` (never auto-loaded). Name for local installs: `itoms_database`.

## Tables (46)
| Group | Tables |
|---|---|
| Auth | `users`, `roles`, `permissions`, `user_roles`, `role_permissions`, `departments`, `user_sessions`, `login_attempts`, `settings` |
| Helpdesk | `ticket_categories`, `ticket_priorities`, `tickets`, `ticket_comments`, `ticket_attachments`, `ticket_history`, `ticket_sla`, `ticket_feedback` |
| Assets | `asset_categories`, `asset_locations`, `asset_vendors`, `assets`, `asset_assignments` (event history), `asset_maintenance`, `asset_transfers`, `asset_disposals` |
| Knowledge | `kb_categories`, `kb_articles`, `kb_tags`, `kb_article_tags`, `kb_versions`, `kb_feedback` |
| Loans | `loan_requests`, `loan_items`, `loan_history`, `loan_approvals` |
| Monitoring | `monitored_services`, `uptime_checks`, `incidents`, `incident_updates`, `monitoring_alerts` |
| Shared | `notifications`, `audit_logs`, `email_logs`, `sync_devices`, `sync_operations`, `system_backups` |

`user_sessions` and `login_attempts` support revocation and throttling (additions to the minimum list).

## Key relationships
`tickets` → `users` (requester, assignee), `ticket_categories`, optional `assets`, `monitored_services`, `kb_articles`. `loan_items` → `loan_requests` + `assets`. `assets.status` is the single source of truth for availability; every transition happens inside a transaction with `SELECT … FOR UPDATE` on the asset row, so two users cannot take the same item.

## Concurrency
`tickets.version`, `assets.version`, `kb_articles.version` implement optimistic locking (stale writes are refused). `client_uuid` (tickets, loan_requests) and `sync_operations.op_uuid` make offline replays idempotent.

## Backups & migrations
See BACKUP_RESTORATION.md and `database/migrations/README.md`.
