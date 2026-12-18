# Phase 25 — Script-to-Scene AI

Apply migration 012 after 009, pull main and restart FastAPI.

In Orchestrator, choose an approved Script task and click Plan Scenes (2–8). OpenRouter generates narration excerpts and original image prompts. Scenes are stored as pending_review; approve or reject each scene. Copy an approved prompt to the Phase 24 Image Studio manually, review the generated image, then stage images in Phase 23.

This is text planning only, not automatic image generation, image-to-scene linking, media rendering or publishing. Review claims and rights. Model may return invalid JSON; in that case no scenes are stored. Requires APP_WRITE_TOKEN and configured OpenRouter free text model. Windows end-to-end testing pending.
