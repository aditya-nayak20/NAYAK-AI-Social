# Phase 27 — Opt-in background image generation

Apply migration 014 after 013. Requires local model enabled (ENABLE_LOCAL_IMAGE_AI=1), model directory, dependencies and APP_WRITE_TOKEN.

Queue a human-approved scene using POST `backend/php/api/orchestrator/scene_image_enqueue.php` with `{"scene_id":1,"confirmation":"QUEUE_SCENE_IMAGE"}` and X-App-Token. Run `scripts/windows/run-scene-image-worker.ps1` manually first; optionally register `scripts/windows/install-scene-image-worker.ps1` to process one queued image per 15 minutes. Queueing is explicit, not automatic for all scenes.

The worker uses a nonblocking local lock, reserves the scene in MySQL, calls the existing local image generation endpoint and stores the PNG filename as `generated`, **not approved**. Image approval and media staging remain separate manual actions. Failed jobs are marked failed with no automatic retry; inspect logs before recovery. A process killed during inference can leave `running`/ `generating` records requiring careful manual recovery. No rendering or publishing.

Windows end-to-end testing is pending. The worker expects Apache/MySQL-independent CLI PHP access to MySQL, and FastAPI + model online. Local GPU/CPU limitations apply.
