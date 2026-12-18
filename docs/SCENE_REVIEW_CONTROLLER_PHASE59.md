# Phase 59 — Scene Review Controller

The existing Pipeline Monitor now loads scenes for the inspected project's latest Script task using `GET /backend/php/api/orchestrator/scenes.php?task_id=...`.

Each scene displays narration, image prompt, scene review status and image status. **Pending-review scenes only** can be edited and explicitly approved/rejected via the existing `scene_review.php` endpoint. The user must confirm each decision and supply `APP_WRITE_TOKEN` for each POST; it is not persisted in browser storage. The backend enforces pending_review status and a 10–600-character image prompt. Approved/rejected scenes cannot be edited again through this controller.

No automatic image generation, rendering or publishing. No new migration. Existing Phase 25/26 migrations required. Windows XAMPP live testing pending. Browser prompt is a development-only credential entry mechanism; a dedicated admin login is needed before deployment.
