# Phase 43 — Background Worker Health Monitor

Visit `frontend/pages/pipeline-monitor/` and select **Refresh worker health**. The new read-only `backend/php/api/orchestrator/worker_health.php` endpoint summarizes existing `production_worker_heartbeats` rows for scene-image and video-render workers. It labels heartbeat freshness conservatively and never claims Windows Task Scheduler or a process is actually alive.

Agent and content scheduler workers are displayed as **not instrumented**, because they do not currently write heartbeat records. Missing heartbeat is **not** proof that a worker is stopped. A recorded running status is **unverified** and must not be automatically recovered. Windows Task Scheduler and logs are authoritative for process diagnosis.

No new database migration; requires migration 015. No background polling, worker restart, retries, generation or publishing. End-to-end Windows testing pending.
