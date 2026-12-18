# Phase 58 — Guided Production Actions

The Pipeline Monitor project inspector now exposes two **manual, explicitly confirmed** write actions when the existing project readiness API recommends them:

1. `plan_scenes`: POST to existing `scenes.php` with the approved Script task ID and `confirmation=PLAN_SCENES`.
2. `stage_media`: POST to existing `script_to_media.php` with `use_approved_scenes=true`, the Script task ID and `confirmation=STAGE_APPROVED_SCRIPT`.

The browser asks for a fresh local `APP_WRITE_TOKEN` for each action and does not save it to localStorage, sessionStorage, cookies or the database. Browser prompt entry is not a substitute for a dedicated secure admin login. The PHP endpoints independently enforce the write token and script/scene/image approval gates; the frontend's recommendation is not trusted authorization. The UI refreshes the project snapshot after success and reports server-side rejections.

No automatic scene approvals, image generation, media approval, rendering or publishing. No new database migration. Windows XAMPP end-to-end tests pending.
