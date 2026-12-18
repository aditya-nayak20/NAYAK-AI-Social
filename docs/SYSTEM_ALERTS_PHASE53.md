# Phase 53 — Read-only AI System Alerts

Local GET endpoint `backend/php/api/orchestrator/system_alerts.php` and a Pipeline Monitor panel display **on-demand** alerts for:
- Missing worker heartbeat (informational: optional workers may not be installed).
- Last worker failure or heartbeat older than 3x its expected interval.
- Three or more failed Planner/Script/SEO tasks per agent in 24 hours.
- Running tasks not updated for 30 minutes.
- Three or more recorded failed/incomplete tests in 24 hours.

Alerts are calculated from current MySQL snapshots on page load or manual refresh. They are **not push notifications**, do not prove an outage, and do not run automatic recovery. No migrations beyond existing Phase 29 heartbeat tables and Phase 49 test history table. No AI calls, task mutation, uploads or publishing. Windows integration testing pending.
