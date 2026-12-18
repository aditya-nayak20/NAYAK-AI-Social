# Phase 82 — Channel Agent Priority & Capacity

**New migration:** `database/migrations/024_channel_agent_queue_policies.sql` creates per-channel policies: priority `high/normal/low`, `max_running` default 1, `max_queued` default 100. Run after Phase 80 migration 023.

**Dispatcher:** `backend/php/api/orchestrator/run_once.php` now selects higher-priority channels first, round-robin among channels in the same priority tier, and skips channels with running task counts at or above `max_running`. The dispatch cursor row is locked during selection. **High priority can starve lower priority under sustained load.** Existing paused/disabled checks, retry caps and human review gates remain.

**Advisory capacity:** `max_queued` is **NOT enforced** at enqueue points, because the application has several independent task creators. The dashboard displays a warning when queued tasks reach the threshold; do not assume it prevents overfilling. A future phase must enforce queue limits transactionally in every task creation/handoff path.

**API:** localhost GET/POST `backend/php/api/orchestrator/channel_agent_policy.php`; POST requires `X-App-Token`, `SAVE_CHANNEL_AGENT_POLICY`, priority high/normal/low, max_running 1–5 and max_queued 1–1000. Frontend editor is in Pipeline Monitor under Channel Agent Priority & Capacity.

**Windows rollout:** Stop the agent worker, back up MySQL, pull latest code, run migration 024, then restart the worker. Example:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\024_channel_agent_queue_policies.sql"
E:\xampp\php\php.exe -l backend\php\api\orchestrator\run_once.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_agent_policy.php
```

No live Windows/MySQL test has been run. No automatic public publishing was enabled.
