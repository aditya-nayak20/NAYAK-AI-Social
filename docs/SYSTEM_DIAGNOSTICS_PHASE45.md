# Phase 45 — System Health & Diagnostics

The Pipeline Monitor includes a read-only **System Diagnostics** panel. Its localhost-only GET endpoint `backend/php/api/orchestrator/system_diagnostics.php` checks PHP/Apache request handling, cURL, PDO MySQL, DB connectivity, heartbeat migration 015, presence (not values) of local APP_WRITE_TOKEN and OpenRouter configuration, manual YouTube upload feature flag, and a bounded 3-second request to `http://127.0.0.1:8018/health`.

FFmpeg is **not executed**: the panel only reports whether an explicitly configured FFMPEG_BIN path points to a file, otherwise **not verified**. OpenRouter is **not contacted**, so credentials, model access and quota are not validated. Health checks do not establish real Windows Scheduled Task state or successful video rendering.

No new migration. No credentials returned. No generation, retry, restart, upload or publishing. Windows end-to-end testing pending.
