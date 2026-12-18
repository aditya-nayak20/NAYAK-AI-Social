# Phase 12 — Manual failure recovery

Failed agent tasks can now be requeued with explicit user confirmation and a bounded retry count.

1. Open `http://localhost/NAYAK_AI_Social/frontend/pages/orchestrator/`.
2. Enter the local write token, refresh the task list, and click **Retry Failed Task** for a failed job.
3. Confirm. The API checks `attempts < max_attempts` in a MySQL transaction and records a `manual_retry` event.
4. Click **Run Next Task** to execute the queued task.

API: POST `backend/php/api/orchestrator/retry.php`, JSON `{"task_id":1,"confirmation":"RETRY_TASK"}`, with `X-App-Token`.

This does not recover interrupted `running` jobs, automatically retry errors, or trigger publishing. Failed jobs should be investigated before retrying. Requires migration 005.