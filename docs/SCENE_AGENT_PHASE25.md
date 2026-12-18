# Phase 25 — Script-to-Scene Planning

Apply migration 012 after 009; pull main and restart FastAPI.

The **Orchestrator Dashboard** offers **Plan Script Scenes** for a Script task with human-approved quality. The PHP API `orchestrator/scenes.php` deterministically splits the stored script into 1–8 scene excerpts, prepares image prompt suggestions, and stores each scene as `pending_review`. Use **Review Scenes** to edit image prompts and explicitly approve or reject each scene. Copy approved prompts to Phase 24 Image Studio manually, inspect images and stage them via Phase 23.

A separate experimental OpenRouter text endpoint `POST /api/agents/scenes/plan` can propose 2–8 scenes from an authenticated script request. It is **not wired to the PHP scene queue**: the current dashboard uses deterministic scene splitting, not model-generated segmentation. AI responses require JSON and may fail validation.

No automatic image generation, scene-to-image linking, media rendering or publishing. Human review is required. Windows end-to-end testing pending.
