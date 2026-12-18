# Phase 54 — AI System Alert History

Import `database/migrations/022_system_alert_history.sql` after backing up MySQL. The existing alert evaluation logic is reused by the new localhost-only `backend/php/api/orchestrator/alert_history.php`.

GET returns the latest 150 stored alert records (severity, first/last seen, open/resolved). No write token is needed for localhost reads. To record a snapshot, explicitly POST with `X-App-Token` and JSON `{"action":"snapshot","confirmation":"RECORD_ALERT_SNAPSHOT"}`. This evaluates the same heuristic alerts as Phase 53, upserts active alerts and marks absent previously recorded alerts resolved. This is **snapshot-based resolution**, not proof that an incident was fixed. The dashboard displays history but does not automatically run snapshots or ask for tokens.

Snapshots only occur on authenticated POST; there is no scheduled collection, notification, auto-retry or publishing. The key is a stable hash of alert type and source, so recurring incidents reuse their history record. No Windows integration tests performed.
