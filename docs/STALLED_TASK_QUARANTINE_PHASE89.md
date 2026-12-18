# Phase 89 — Operator-Controlled Stalled Task Quarantine

This phase adds `backend/php/api/orchestrator/stalled_task_quarantine.php` and a guarded **Quarantine stalled task (no retry)** action in the Pipeline Monitor's Phase 88 triage section. No new migration; requires Phase 88 migration 027.

**Preconditions:** The task is still `running`, at least 30 minutes old, and has a saved `do_not_retry` triage decision. An operator must independently confirm **both** that the original worker process stopped and that any external AI/provider call stopped or cannot complete. The API requires authenticated `X-App-Token`, exact `QUARANTINE_STALLED_TASK` confirmation, both boolean attestations and 20–1000 characters of explanation. It locks the task, checks status and age, conditionally updates status to `failed` and `attempts=max_attempts`, and inserts a task event within one transaction. This prevents ordinary retry endpoints from requeueing it.

**Limitations and risk:** Operator assertions are not independently verified by software. The old worker can still finish if the assertion is wrong; no lease token/fencing protocol exists yet. The action does not cancel provider requests, revoke a worker, undo billing, or ensure exactly-once execution. Do not quarantine if there is any chance the original call remains in flight. No automatic reset, retry, rendering or publishing. Only a privileged manual database intervention could restore an exhausted task; such intervention must be audited.

**Windows checks:**

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_stalled_task_quarantine.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\stalled_task_quarantine.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`, save `do_not_retry` triage, refresh, then quarantine only after verifying both shutdown conditions. No live test has been performed by the assistant.
