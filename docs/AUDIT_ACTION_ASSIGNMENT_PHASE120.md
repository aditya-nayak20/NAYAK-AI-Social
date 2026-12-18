# Phase 120 — Manual audit action assignment and responsibility

Apply migration 035 after 033 (and 034 if using the priority dashboard). New and existing actions default to unassigned. An operator can assign/reassign/unassign pending actions to a manually entered team label or one of the existing planner, script and SEO agent role labels. The labels are **not authenticated identities or verified agent availability**. AI assignment records responsibility for later human review; it does not enqueue work, notify a person, grant access, change production content, or authorize publishing.

GET is local-only, requires channel_id, supports pending/all scope and owner type, returns exact counts for the channel/scope (before owner filter), up to 200 actions, and latest 500 events for visible actions. Truncation is flagged. Closed actions are read-only; their assignments are retained, including on reopen. POST is local and token gated; explicit confirmation, a valid label/revision and a 10–1000-byte reason are required. Action row locking, revision comparison and an atomic append-only history write prevent silent overwrites. No status or priority changes.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-assignment/`.

## Test
- `python scripts/tests/check_audit_action_assignment.py`
- `php -l backend/php/api/orchestrator/production_audit_action_assignment.php`
- Apply 035 on a local test DB. Verify default, team assignment, AI role reassignment, unassign, history, invalid role/blank label, stale and completed action conflicts, missing token, and scope filters. Confirm no new orchestrator job or notification.
