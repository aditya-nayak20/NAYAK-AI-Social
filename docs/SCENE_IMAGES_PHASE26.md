# Phase 26 — Scene-to-Image Pipeline

Import migration 013 after 012. Restart FastAPI and configure the optional Phase 24 local Diffusers model (ENABLE_LOCAL_IMAGE_AI=1 and LOCAL_IMAGE_MODEL_PATH). GPU/CPU model dependencies and license remain your responsibility.

For a **human-approved scene**, use POST `orchestrator/scene_image.php` with `{"scene_id":1,"action":"generate","confirmation":"GENERATE_SCENE_IMAGE"}`. This makes one synchronous local image-generation request and stores the staged filename in `orchestrator_scene_images`. Inspect the PNG on disk; then POST `{"scene_id":1,"action":"approve","confirmation":"APPROVE_SCENE_IMAGE"}`. Each scene can have one generated image; no automatic regeneration is provided. Image generation is optional and manual, not background scheduled.

When all scenes belonging to an approved Script have approved images, call existing `script_to_media.php` with `{"task_id":123,"use_approved_scenes":true,"confirmation":"STAGE_APPROVED_SCRIPT"}`. The server derives filenames in scene order, sets captions to empty, and creates a **pending_review** media job. It does not auto-approve or render. The narration remains the approved original Script; audio duration must fit the scene count and configured seconds. The existing manual image-list flow still works.

A failed image request clears the generating reservation for retry. Process termination can leave a generating row; manual database recovery may be necessary after checking no generator is active. Generated files are not served publicly. Windows end-to-end validation pending.
