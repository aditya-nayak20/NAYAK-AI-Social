# Phase 61 — Selected Video Rendering Controller

Pipeline Monitor now displays media jobs for the inspected project. Pending-review jobs can be explicitly approved through the existing `media_approve.php`; approved jobs can be explicitly rendered through the new `media_render_selected.php` endpoint.

The new endpoint requires localhost access, `APP_WRITE_TOKEN`, `confirmation=RENDER_SELECTED_MEDIA`, a valid specific `media_job_id`, media status `approved`, and a channel that is not paused. A transaction claims only that job, preventing the old generic `media_run.php` behavior of selecting the oldest approved job across channels. It invokes the existing loopback FastAPI media renderer and stores the validated MP4 filename. Rendering can take up to 15 minutes. The browser refreshes status after the request returns. Rendered videos still require separate final review and manual publishing preparation.

Requirements: existing media/production migrations, local FastAPI media renderer, FFmpeg, Windows TTS, staged image files and local token. No new migration. The browser does not preview the actual MP4 bytes or verify playable duration; output filename/status is the current check. Windows end-to-end testing pending. No automatic upload or publishing.
