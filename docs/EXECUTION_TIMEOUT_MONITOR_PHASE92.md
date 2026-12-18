# Phase 92 — AI Worker Execution Timeout Monitoring

The read-only `backend/php/services/task_execution_timeout.php` classifies running tasks using Phase 91 execution activity data. The Pipeline Monitor now displays warning codes and levels from `execution_activity.php`.

Default warnings: **30 minutes** since last activity checkpoint (`activity_checkpoint_overdue`), **60 minutes** total execution runtime (`execution_runtime_overdue`), and potential still-running provider calls (`provider_call_may_still_be_running`). Legacy running tasks without a Phase 90 fencing token show `legacy_missing_fencing_token`. The thresholds are **operator warnings, not lease TTLs**. `safe_to_takeover=false`, `lease_expired=null`, `automatic_takeover=false` always. No DB writes, task reset, retry, provider cancellation, or public publishing.

**Critical distinction:** Phase 91 checkpoints are emitted only between synchronous PHP steps. During a long OpenRouter HTTP request there is no periodic heartbeat. A warning cannot establish that the original process stopped; check process state, provider calls, logs and the Phase 88/89 triage before any manual quarantine. A real lease would require periodic renewal from an independently running worker and token-fenced writes, plus tested expiry and takeover semantics.

No migration is needed for Phase 92; migration 029 from Phase 91 must already be applied. Stop active workers for deployment, pull code and run offline tests:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_execution_timeout_monitor.py
E:\xampp\php\php.exe -l backend\php\services\task_execution_timeout.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\execution_activity.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. No live Windows/MySQL test has been performed.
