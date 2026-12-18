# Phase 91 — Fenced AI Worker Activity Checkpoints

Migration `database/migrations/029_task_execution_activity.sql` adds `execution_activity_at` and `execution_stage` to `orchestrator_tasks`. The token-fenced `record_task_execution_activity()` helper records `claimed` (at claim), `preparing`, `provider_call`, `provider_returned`, and `saving` stages. The `run_once.php` worker writes checkpoints around its script/SEO AI provider call and before saving the result. A worker that has lost its execution token cannot update activity or commit its result.

The localhost-only `backend/php/api/orchestrator/execution_activity.php` lists up to 100 running tasks, their last activity stage, age and whether a fencing token exists. Pipeline Monitor has a read-only activity section. `possibly_stalled` means 30+ minutes without a checkpoint, **not** confirmed worker failure.

**Not a true heartbeat or lease:** During a blocking OpenRouter call, PHP cannot emit regular activity checkpoints. There is no lease expiry, periodic heartbeat, cancellation, automatic takeover, or recovery. Provider calls may remain active even after a task looks stale. Operator investigation is required before any Phase 89 quarantine. MySQL live tests not performed.

Stop workers and in-flight requests, back up MySQL, pull code and apply migration 029 before restarting:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\029_task_execution_activity.sql"
python scripts/tests/check_execution_activity.py
E:\xampp\php\php.exe -l backend\php\services\task_execution_activity.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\execution_activity.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\run_once.php
```

No automatic publishing. Future work: separate heartbeat process or nonblocking provider orchestration and fenced lease renewal with concurrency tests.
