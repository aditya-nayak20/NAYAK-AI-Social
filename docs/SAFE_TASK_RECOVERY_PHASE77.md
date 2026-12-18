# Phase 77 — Safe Failed / Stalled Task Recovery

Existing manual retry endpoint `backend/php/api/orchestrator/pipeline_manual_retry.php` now also rejects retries on disabled channels (in addition to existing checks for `failed` status, attempts below max, and paused channels). It requires localhost, a valid `X-App-Token`, and explicit `RETRY_FAILED_PIPELINE_TASK` confirmation. It never retries running tasks.

New read-only GET endpoint `backend/php/api/orchestrator/task_investigation.php?task_id=123` returns the selected task's status, channel, recent task events and other tasks from the same project. `possibly_stalled` means running for more than 30 minutes; it is not proof the process has stopped. This endpoint cannot reset or restart tasks.

Offline regression test:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
python scripts/tests/check_safe_recovery.py
```

With Apache/MySQL running, view investigation JSON locally in browser at `http://127.0.0.1/NAYAK_AI_Social/backend/php/api/orchestrator/task_investigation.php?task_id=123` (replace 123 with a real task ID).

**Operator procedure:** inspect logs and provider request outcomes before deciding whether a failed task can be retried. Do not automatically reset a running task; a slow provider call may still be active and cause duplicate work. No publishing automation was added. Live Windows tests are pending.
