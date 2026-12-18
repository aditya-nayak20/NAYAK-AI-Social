# Phase 15 — Approved media queue

Import `database/migrations/006_media_jobs.sql` in MySQL. Start XAMPP and local FastAPI on 127.0.0.1:8018 with FFmpeg and Windows speech configured.

API endpoints (PHP):
- POST `orchestrator/media.php`: create `pending_review` job with `project_id`, `narration`, `images`, optional `captions`, `format`, `language`, `scene_seconds`.
- GET `orchestrator/media.php`: list media jobs.
- POST `orchestrator/media_approve.php`: `{"job_id":1,"confirmation":"APPROVE_MEDIA"}`.
- POST `orchestrator/media_run.php`: `{}` runs one approved media job.

All writes require the local `X-App-Token`. The job executes local Windows TTS and FFmpeg, saves an MP4 filename, and never uploads.

**Important:** This queue is separate from `orchestrator_tasks` and is not yet a unified multi-agent DAG. A user must explicitly approve and run each media job. PHP waits synchronously up to 900 seconds; Apache/PHP execution limits may require adjustment. A crash may leave a job in `running`. A timeout may occur after video rendering has completed, so inspect local files before retrying. Windows end-to-end tests remain pending.
