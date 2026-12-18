# Phase 76 — Worker Concurrency and Duplicate-Task Diagnostics

Source fix: `backend/php/api/orchestrator/run_once.php` now excludes queued tasks where `attempts >= max_attempts` and verifies exactly one row was updated during task claim. Existing `SELECT ... FOR UPDATE` and the `queued` status predicate remain. It still does not provide exactly-once execution across process crashes or network failures; human review remains mandatory.

New CLI-only read-only `backend/php/cli/check_worker_concurrency.php` reports counts by task status, exhausted queued attempts, running tasks older than 30 minutes, and tasks with multiple `completed` events. Multiple completion events are diagnostic signals, not definitive proof of duplicate AI provider requests. It does not modify any task or restart workers. Integrated into `scripts/windows/audit-integration.ps1`.

Run after `git pull origin main`:

```powershell
E:\xampp\php\php.exe backend\php\cli\check_worker_concurrency.php
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1
```

Requires existing MySQL tables, including `orchestrator_tasks.updated_at` and `orchestrator_events`. Live multi-process contention tests have **not** been run on Windows. Never automatically reset running tasks without first checking the provider call outcome and downstream events.
