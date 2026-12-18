# Phase 87 — Schedule Slot and AI Handoff Idempotency

**Migration:** `database/migrations/026_task_handoffs.sql` creates `orchestrator_task_handoffs` with a unique source task ID and unique child task ID. The Planner→Script and Script→SEO handoffs in `backend/php/api/orchestrator/run_once.php` check for an existing receipt and otherwise insert the child task and receipt within the same transaction. This adds a durable database uniqueness boundary; it does **not** prevent duplicate external AI calls if a worker crashes or a failed task is retried.

**Schedule slots:** `schedule_dispatches` already has `UNIQUE(schedule_id,slot_at)` from migration 008. Both the authenticated `schedule_tick.php` endpoint and Windows `schedule_worker.php` now check for an existing receipt before queue admission and skip duplicate slot creation, advancing the due schedule. The unique database constraint remains the final defense against concurrent duplicates. If a duplicate insert race still triggers a unique-key error, the transaction rolls back and can be investigated; no unsafe automatic retry.

**Caveats:** The single shared cursor is not a universal transaction mutex for every schedule writer; a unique constraint is necessary. An orphan task created by legacy code without a receipt is not automatically repaired. This phase does not provide exactly-once execution, provider billing guarantees, or public publishing automation. Phase 86 UUID receipts still protect manual Planner submissions separately.

**Windows deployment:** Stop agent and schedule workers; back up MySQL; pull code and apply migration 026 before restarting either worker. Previous migrations 008, 023, 024 and 025 must be applied as applicable.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\026_task_handoffs.sql"
python scripts/tests/check_schedule_handoff_idempotency.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\run_once.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\schedule_tick.php
E:\xampp\php\php.exe -l backend\php\cli\schedule_worker.php
```

No live Windows/MySQL integration or concurrent-worker test has been performed. All public publishing remains behind manual review and private-only upload controls.
