# Changelog

## 1.0.0 — 2026-12-17
First complete release.

- Five modules: IT Helpdesk, Asset Inventory, Equipment Loans, Knowledge Base, Uptime Monitoring.
- Authentication, 6 roles, 27 granular permissions, editable role matrix, audit log.
- Installation wizard with lock, requirements checker, no default credentials.
- Offline-first PWA: service worker, IndexedDB queue, UUID-based idempotent sync, conflict detection.
- Resumable database backups with verification and a CLI restore tool.
- SSRF-guarded monitoring with manual checks and token-authenticated external ingest.
- 12 reports with CSV export and print views.
- Static interactive GitHub Pages demo (`/demo`) covering all five modules.
- Test suites: 384 PHP/HTTP integration checks, 62 demo browser-simulation checks, 14 offline-client checks.
