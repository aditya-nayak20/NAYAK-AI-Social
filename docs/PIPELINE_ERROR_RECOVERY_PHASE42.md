# Phase 42 — Pipeline Error Recovery

Open `frontend/pages/pipeline-monitor/`. The recovery panel lists failed and running tasks, including a 30-minute **possibly stalled** warning. This is diagnostic only; inspect Windows Scheduled Task status, PHP logs and active processes before intervening. Running tasks are never automatically reset.

`pipeline_recovery.php` is localhost-only GET; `pipeline_manual_retry.php` is localhost-only POST requiring `APP_WRITE_TOKEN`, `task_id` and confirmation `RETRY_FAILED_PIPELINE_TASK`. Only failed tasks below the attempt limit on unpaused channels are requeued. The existing opt-in agent worker must run to process them. No automatic retry, rendering or publishing. No new migration.

The current recovery list includes failed/running orchestrator tasks across projects, not just strategy-derived projects. Test Windows integration before production use.
