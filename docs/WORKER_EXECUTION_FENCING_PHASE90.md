# Phase 90 — AI Worker Execution Fencing

Migration `database/migrations/028_task_execution_fencing.sql` adds nullable `execution_token` (32 ASCII hex characters), `execution_started_at` and an index to `orchestrator_tasks`. `run_once.php` generates a random per-attempt token with `bin2hex(random_bytes(16))` when it atomically claims a queued task. Result completion and failure updates now require `WHERE status='running' AND execution_token=?`; they clear the token on terminal transition. If ownership has changed, the stale worker cannot write its draft or handoff. `stalled_task_quarantine.php` also clears the token when an operator quarantines a task.

**Important limits:** This is a **fencing token**, not a renewable lease. There is no heartbeat/expiry, automatic lease transfer, automatic running-task retry, provider-call cancellation or exactly-once guarantee. External provider calls may continue and incur costs even if their database write is fenced. Existing running tasks have NULL tokens after migration; investigate rather than automatically reset them. The `run_once.php` completion transaction still has a possible cursor/task lock-order inversion from Phase 83; test concurrency before production use. All task writers that can modify `running` tasks should be audited for fencing consistency in a later phase.

**Deployment:** Stop the AI worker and any in-flight run_once requests, back up MySQL, pull code, apply migration 028, then run static checks and PHP lint before restarting.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\028_task_execution_fencing.sql"
python scripts/tests/check_execution_fencing.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\run_once.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\stalled_task_quarantine.php
```

No Windows/MySQL integration test has been performed. This does not enable automatic publishing.
