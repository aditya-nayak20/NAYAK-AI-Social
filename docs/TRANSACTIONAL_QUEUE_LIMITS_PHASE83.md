# Phase 83 — Transactional Channel Queue Admission

Added `backend/php/services/channel_queue_capacity.php`. Within an existing PDO transaction, all supported orchestrator task writers lock the existing single-row Phase 80 `orchestrator_channel_dispatch_cursor` (`FOR UPDATE`), find the project's channel, read `channel_agent_queue_policies.max_queued` (default 100) and count queued tasks for that channel. If at capacity, the operation throws `CHANNEL_QUEUE_CAPACITY_REACHED` and rolls back. Manual HTTP queue/retry endpoints return HTTP 409. This serializes admission checks **among application writers using this helper**.

Wired into eight paths: `index.php` (manual planner), `schedule_tick.php`, CLI `schedule_worker.php`, `strategy_pipeline.php`, `quality_revise.php`, `run_once.php` (script/SEO handoff), `retry.php`, `pipeline_manual_retry.php`. The channel policy editor now describes capacity as enforced for these application writers.

**Limitations / important behavior:**
- Direct SQL inserts, external scripts and any undiscovered task writers do not use the helper; the database has no queue-capacity trigger.
- A full queue at Planner→Script or Script→SEO handoff currently rolls back that task's completion transaction; the orchestrator records a failed task, rather than silently losing the handoff. Inspect failed tasks and retry manually once capacity is available. This can cause a new AI provider call on retry.
- A full queue in the Windows schedule worker causes that worker pass to fail without advancing the blocked schedule; subsequent runs can retry.
- Because the cursor row is locked as a global admission mutex, heavy traffic may reduce throughput or cause lock waits; callers that lock other rows first can deadlock under concurrency. MySQL will roll back a deadlock victim; no silent success should be assumed.
- Legacy projects with `channel_id IS NULL` are exempt. A capacity limit is not a quota on all project tasks or on public uploads.

**Prerequisites:** Phase 80 migration 023 and Phase 82 migration 024, MySQL InnoDB. Stop agent/schedule workers and back up DB before deployment. No new SQL migration in Phase 83.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_queue_capacity.py
E:\xampp\php\php.exe -l backend\php\services\channel_queue_capacity.php
```

Static tests only; Windows/MySQL concurrency and browser behavior are not yet validated. Public video publishing remains human-controlled.
