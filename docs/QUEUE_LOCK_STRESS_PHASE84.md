# Phase 84 — Safe Queue Lock Contention Stress Test

New CLI probe `backend/php/cli/probe_queue_lock.php` opens a transaction, locks the existing Phase 80 dispatch cursor row using `SELECT ... FOR UPDATE`, holds the lock for 0–1500 ms, then rolls back. It does **not** insert, update or delete tasks. New Python harness `scripts/tests/test_queue_lock_contention.py` runs up to 8 concurrent PHP CLI processes, records wait times and errors, and prints JSON. Default is safe dry-run, with explicit `--live` needed for database connections.

## Windows commands

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/test_queue_lock_contention.py
E:\xampp\php\php.exe -l backend\php\cli\probe_queue_lock.php
python scripts/tests/test_queue_lock_contention.py --live --php E:\xampp\php\php.exe --workers 4 --hold-ms 250
```

Requires running MySQL, working DB configuration and migration 023. Stop scheduled workers and back up DB before live test to avoid contention with production tasks. Avoid running during real AI generation. This tests **cursor lock contention only**, not full queue-admission concurrency, task idempotency, deadlock handling, fairness, or video pipeline correctness. SQLSTATE errors and timeouts are reported, not automatically retried; adding safe bounded deadlock retries requires auditing every task writer's transaction and lock order. No live Windows test was performed by the assistant.
