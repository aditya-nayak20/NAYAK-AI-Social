# Phase 85 — Safe Database Deadlock Retry Foundation

Added `backend/php/services/queue_transaction_retry.php` with `queue_is_transient_lock_error()` (MySQL driver errors 1205 lock timeout, 1213 deadlock; SQLSTATE 40001/41000) and `queue_transaction_retry(PDO, callable, maxAttempts)` with 1–3 attempts, rollback and bounded jitter backoff. **Only use for complete, idempotent database-only transactions** when no transaction is already open. Do not wrap calls with external effects such as OpenRouter, HTTP, FFmpeg, uploads, file writes, or emails. A transaction that has already partially committed external effects cannot safely be replayed.

Integrated only into the read-only Phase 84 CLI cursor probe (`backend/php/cli/probe_queue_lock.php`). The probe uses a transaction, locks cursor row, sleeps briefly, then commits without changing any database data. The Python stress harness now validates `transaction_committed` and `read_only` instead of `rolled_back`.

**Not yet integrated into production queue writers.** Existing queue creation/handoff paths can still return a lock error, and production deadlocks still require investigation and operator-controlled retry. That limitation is intentional pending idempotency keys, lock-order audit and integration testing.

Windows checks:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_safe_db_retry.py
E:\xampp\php\php.exe -l backend\php\services\queue_transaction_retry.php
E:\xampp\php\php.exe -l backend\php\cli\probe_queue_lock.php
python scripts/tests/test_queue_lock_contention.py --live --php E:\xampp\php\php.exe --workers 4 --hold-ms 250
```

For the live probe, start MySQL and ensure migration 023 is applied; stop production workers and back up first. No live test has been performed by the assistant. No new migration or automatic publishing.
