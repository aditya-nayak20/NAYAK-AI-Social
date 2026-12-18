# Phase 119 — Manual Audit Action Priority and Escalation

Apply `database/migrations/034_audit_action_priority.sql` after migration 033. Existing actions default to normal / not escalated without a backfill. Classification is separate from action status and does not reset creation age or other tracker timestamps. Four manually selected priorities: low, normal, high, urgent. Escalated is an independent local marker, not a message, assignment, policy finding, or publishing permission.

The dashboard is local-only. GET requires a channel ID, supports priority/escalation and pending/all filters, and returns at most 200 actions with newest 500 classification events for visible actions (both truncation flags provided). Pending actions come before closed actions, then escalated, urgent-to-low, and oldest-first. The all scope shows completed/dismissed classifications read-only. Prior classifications remain when an action is closed or reopened; the operator should review them after reopening.

POST requires the existing local write token, explicit confirmation, action ID, expected revision, priority, boolean escalation and a 10–1000 byte reason. The existing action row is locked before checking pending status; revision conflicts and no-op changes return 409. Classification and append-only event are committed together. No automatic action, publishing, messaging, or notification.

## Test locally
- `python scripts/tests/check_audit_action_priority.py`
- `php -l backend/php/api/orchestrator/production_audit_action_priority.php`
- Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-priority/`.
- With a test action, verify default values, save high+escalated, clear escalation, check history/revisions, confirm stale and terminal changes return 409, missing token returns 403, invalid priority/boolean returns 422. Verify no action status changes.
