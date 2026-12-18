# Phase 93 — AI Worker Timeout Alerts and History Integration

`backend/php/services/system_alert_evaluator.php` now reuses the Phase 92 `classify_task_execution_timeout()` function to classify **running** tasks. Warnings are aggregated by `(warning_code, agent)` rather than per task, keeping alert keys stable and limiting duplicate history records. The resulting `execution_*` alerts appear in the existing read-only System Alerts endpoint and can be recorded in the existing `system_alert_history` table through the authenticated manual `alert_history.php` snapshot action. The existing snapshot uses `sha256(type|source)` as its stable alert key and marks missing alerts resolved on a later snapshot.

The warning categories are `activity_checkpoint_overdue` (30 minutes since checkpoint), `execution_runtime_overdue` (60 minutes execution), `provider_call_may_still_be_running` (provider call stage with stale checkpoint), and `legacy_missing_fencing_token`. These are **diagnostic** and do not prove a worker died, that a provider call was cancelled, or that a real lease expired. No task takeover, retry, reset or automatic publishing is enabled. No migration is required beyond previously applied 022 (alert history), 028 (execution token) and 029 (execution activity).

**Deployment and verification (Windows):**

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_timeout_alert_integration.py
E:\xampp\php\php.exe -l backend\php\services\system_alert_evaluator.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/` and use **Refresh alerts**. Use the existing authenticated **Record alert snapshot** workflow to persist alerts, then **Refresh alert history**. Static tests have been committed but not executed on the user's Windows/MySQL environment. This does not provide real-time push notifications.
