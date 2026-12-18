# Phase 44 — Agent and Scheduler Worker Heartbeats

The existing CLI Agent Worker and Content Scheduler now record best-effort start, completed/idle and failed states in `production_worker_heartbeats`, using `backend/php/services/worker_heartbeat.php`. This reuses migration `015_production_controls.sql`; no new migration.

The local read-only `worker_health.php` endpoint now treats `agent` and `schedule` as instrumented workers alongside scene-image and video-render. The dashboard at `frontend/pages/pipeline-monitor/` displays their heartbeat records.

Important: a recorded heartbeat is **not** a Windows process health check. Missing or old heartbeats may mean the Windows Scheduled Task was never installed, the machine is off, or the worker was not invoked. Heartbeat writes are best-effort and do not prevent worker execution if telemetry fails. Failed worker runs are logged. No automatic restart, retry, media rendering or publishing was added.

After pulling changes, ensure Apache/MySQL are running and the relevant Windows Scheduled Tasks are explicitly installed and enabled if desired. Live Windows integration testing remains pending.
