# Phase 121 — Manual audit action deadlines and reminder dashboard

Apply migration 036 after 033. Previously existing actions are unscheduled until an operator assigns a deadline. Enter UTC due date/time, minute precision, years 2000–2100; past deadlines are valid for recording missed targets. Set advance reminder lead from 0 to 720 hours (0 disables advance indication). Clear the due date to remove it; lead must then be 0.

On every GET, one database UTC clock determines state: closed (completed/dismissed), unscheduled (no date), overdue (due_at <= now), due_soon (positive lead and now within lead window), or scheduled. This is distinct from Phase 118's age-based indicator. GET requires channel_id, supports pending/all scope and state filter, has exact pre-state-filter counts and bounded lists/events with truncation flags. Dashboard indicators are calculated only during loads/refresh; no background jobs, emails, push notifications or automatic escalation. Closed actions retain deadlines as read-only history, and reopened actions retain the last deadline.

POST requires local write token, confirmation, valid date/lead/revision and reason (10–1000 bytes); the action row is locked, stale or unchanged updates return 409, and append-only history is committed atomically. No existing action status, priority, assignment or production content is changed.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-deadline/`.

## Test
- `python scripts/tests/check_audit_action_deadline.py`
- `php -l backend/php/api/orchestrator/production_audit_action_deadline.php`
- Apply migration 036 to local test database. Test setting/editing/clearing deadlines, invalid date and lead, exactly-at deadline, exactly-at reminder window, lead off, stale revision, closed action, and missing token. Confirm no external notifications or status changes.
