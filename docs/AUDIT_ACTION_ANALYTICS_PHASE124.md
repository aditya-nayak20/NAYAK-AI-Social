# Phase 124 — Audit Action Analytics & Performance Dashboard

New local GET-only dashboard and API, optional channel_id, 1–90 calendar-day trend window (default 30). Uses one repeatable-read snapshot. Migrations 033, 035, 036 are prerequisites; no new migration.

## Metric definitions
- Current completion share = current completed / all actions in channel scope, not a historical completion rate or validated review quality. Closed share includes dismissed. Zero denominator reports null/N/A.
- Current pending workload = open + in_progress grouped by current responsibility type/label, including unassigned. At most 100 groups with explicit truncation. Labels are not verified persons or measures of agent productivity.
- Deadline indicators apply to pending actions: overdue at due_at <= UTC clock, due soon inside a positive reminder window, scheduled otherwise, unscheduled without date. Overdue share denominator is pending actions with deadlines. Closed counts show current deadline presence; no historical on-time completion/SLA claim because deadline revisions and historical timestamp conventions can differ.
- Trends count recorded creations and status transitions by database calendar day. Entries into pending include created/open events and reopened terminal actions. Exits include pending-to-completed/dismissed events. Net pending flow = entries minus exits; it is not a reconstructed backlog and repeated completion after reopening may count multiple times. Historical event times use the database clock convention (not necessarily UTC); deadline clock is explicit UTC. The current snapshot is not restricted to the trend window. No notifications, task execution, updates or publishing.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-analytics/`.

## Test
- `python scripts/tests/check_audit_action_analytics.py`
- `php -l backend/php/api/orchestrator/production_audit_action_analytics.php`
- With local test records, verify empty rates, channel filtering, pending/closed status totals, no deadline, due/reminder boundary, repeat completion and reopen flows, window/zero-filled dates, workload limits and non-local/POST rejection.
