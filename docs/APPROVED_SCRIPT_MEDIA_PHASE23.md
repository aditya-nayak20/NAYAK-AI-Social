# Phase 23 — Approved Script to Media Queue

Import migration 011 after migrations 005, 006, 007 and 009.

1. Generate a Script task, let its automatic quality scan run and explicitly approve quality.
2. Stage 1–30 existing local media image filenames (from the established staged-image workflow) and optionally one caption per image.
3. POST `backend/php/api/orchestrator/script_to_media.php` with `{"task_id":123,"images":["scene1.png"],"captions":["Scene 1"],"confirmation":"STAGE_APPROVED_SCRIPT"}` and the local X-App-Token.
4. The new media job remains `pending_review`; review it in the existing Media Queue, approve it with `APPROVE_MEDIA`, then manually execute `media_run.php`.

One media job can be staged per approved Script task. The project/channel profile supplies voice language and scene duration, while the task format stays authoritative. This phase **does not generate images**; staged files must exist and be valid for the existing renderer. Script drafts longer than 3000 characters must be shortened or edited before staging. The text is taken from the stored approved task result, not arbitrary user-supplied narration.

Human approval of quality is not media approval; neither enables social publishing. Rendering is still a separate manual action. Windows integration tests pending.
