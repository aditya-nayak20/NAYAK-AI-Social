# Phase 118 — Audit Action Aging & Overdue Monitor

A local GET-only endpoint and dashboard show only open/in_progress manual audit actions, oldest creation first. A configurable 1–720 hour threshold defaults to 72 hours. Exactly at the threshold counts as overdue. The age never resets on status updates. Future timestamps are flagged and displayed with age zero. All times use the existing UTC timestamp convention.

Filters: optional channel_id, status=all|open|in_progress, view=all|overdue, overdue_hours=1–720, limit=1–200. Exact summary counts and age buckets cover the selected channel/status scope, regardless of the list filter or limit. The list is capped and truncation is disclosed. Both queries use a shared timestamp and repeatable-read transaction for InnoDB consistency. This is a manual review age indicator, not a policy violation, content approval or publishing permission. No writes, automatic reminders, publishing or new migrations. Phase 116 migration 033 is required.

## Verify
- `python scripts/tests/check_audit_action_aging.py`
- `php -l backend/php/api/orchestrator/production_audit_action_aging.php`
- Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-aging/` on the local XAMPP installation.
- With test data, verify empty state, ages exactly at 24/72/168 hours, a future timestamp, completed/dismissed exclusion, view=overdue, channel filtering, limits, and invalid input (422). Verify POST returns 405 and non-local requests 403.

The 72-hour default is a configurable operational choice, not an externally defined requirement.
