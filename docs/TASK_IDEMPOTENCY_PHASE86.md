# Phase 86 — Idempotent Manual Planner Submission

Migration `database/migrations/025_task_idempotency.sql` creates `orchestrator_task_idempotency` with a unique UUID request key, SHA-256 payload fingerprint and unique task reference. The authenticated `POST backend/php/api/orchestrator/index.php` now **requires** `idempotency_key` (UUID v1–v8). A new request is inserted with its receipt in the same database transaction, after the Phase 83 channel capacity check. Replaying the same key and same project/topic/format returns the existing task ID with HTTP 200 and `idempotent_replay:true`; a reused key with different payload returns HTTP 409. The shared cursor row serializes concurrent receipt checks for supported application requests.

The Master Orchestrator browser form now uses `crypto.randomUUID()`. It retains the UUID after a failed request for an unchanged form payload and generates a fresh UUID for a different payload or after success. A browser reload loses the pending key; this is not durable client-side recovery. External API clients **must be updated** to send an idempotency UUID; old clients will receive HTTP 422.

**Scope:** This only protects manual Planner submissions through `orchestrator/index.php`. Scheduled dispatches, retries, AI handoffs, other APIs, direct SQL writes, and external side effects are **not** globally idempotent. It does not ensure exactly-once AI generation or publishing. The receipt row remains while the linked task exists; deleting the task cascades receipt deletion, so replay after deletion can create a new task.

Stop workers, back up DB, pull and apply migration 025 before using the updated Planner form:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\025_task_idempotency.sql"
python scripts/tests/check_task_idempotency.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\index.php
```

Requires migrations 023 and 024. Static checks only; concurrent MySQL/browser tests remain pending. No automatic public publishing.
