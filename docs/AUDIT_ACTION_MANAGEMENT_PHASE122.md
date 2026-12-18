# Phase 122 — Unified audit action management

The read-only local GET API combines action progress, manual priority/escalation, responsibility labels, and UTC deadline status in one SQL snapshot. The management dashboard links to the existing token-gated channel editors for mutations rather than duplicating write APIs. Links open channel views, not individual action editors; use the displayed action ID to locate the record. The default is all channels, pending only. Filters: optional channel_id, status=all|pending|open|in_progress|completed|dismissed, priority=all|low|normal|high|urgent, owner_type=all|unassigned|team|agent, deadline_state=all|unscheduled|scheduled|due_soon|overdue|closed, escalated=all|0|1, limit=1–200. Counts are exact for all selected filters; list truncation is disclosed. Pending escalation count excludes closed records; total escalation markers can include historical closed markers. The deadline state matches Phase 121. Phase 118 measures age instead of a due date.

No new migration, but migrations 033–036 must already be applied. The classification tables each have one row per action; absent records use normal/not escalated, unassigned and unscheduled defaults. Closed actions sort after pending actions. Pending overdue/due-soon actions sort first, followed by escalation, priority, deadline and creation time. No external notifications, jobs, status updates or publication are triggered by this read-only page.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-management/`.

## Verify
- `python scripts/tests/check_audit_action_management.py`
- `php -l backend/php/api/orchestrator/production_audit_action_management.php`
- On local test database, verify default records, one-to-one join, count consistency with filters/limit, boundary deadlines, closed records, channel scope, editor links, GET-only and non-local rejection.
