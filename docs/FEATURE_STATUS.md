# Feature Status — 26.12.18

## Implemented foundation
- Procedural PHP/MySQL PDO connection and local dashboard APIs.
- Token-protected local write endpoints for channels and projects (API-only).
- FastAPI health, review-first plan endpoint, OpenRouter free-model text draft endpoint.
- Video Studio UI with Plan Video, Generate AI Script, language selector, result copy, loading/error handling.
- Local FFmpeg single-still video renderer and authenticated multi-image slideshow rendering API. See docs/VIDEO_RENDERING.md.
- Video Studio render controls, Windows installed-voice narration, burned-in captions, and token-protected MP4 download.
- Dashboard stats, channel manager, project creation UI and review-first content calendar (pending_review only).
- Schema migration and basic pipeline tests.

- YouTube read-only OAuth with state/PKCE, encrypted tokens, refresh and disconnect/revoke controls (requires Google credentials and local setup).\n\n- Manual review-first private YouTube upload API and browser queue dashboard (disabled by default; requires migration 004, expanded OAuth consent and explicit approval).\n\n- Review-first AI draft-to-FFmpeg video pipeline UI (requires local images; no unattended execution).\n\n- Local orchestrator task queue with manual planner execution, MySQL statuses and event history (migration 005).\n\n- Manual Planner → Script Template → SEO Draft task handoffs, persisted results and event viewer (no AI execution in these agents).\n\n- Script and SEO task execution through authenticated local FastAPI and configured OpenRouter free model (manual run only).\n\n- Review-gated Voice + Video Editor media endpoint reusing Windows offline TTS and FFmpeg (not yet wired to DB queue).\n\n## Not yet implemented
- Multi-user authentication, Facebook/Instagram OAuth and production security review.
- Full AI-backed multi-agent execution, generative video/image providers and advanced multi-scene editing.
- Automatic publishing, scheduled upload worker, resumable chunk retry/recovery and platform analytics.
- Production-grade authentication, rate limiting and public deployment.

**Safety:** Local development only. The OpenRouter key stays in config/.env. Publishing is disabled. AI draft text must be fact-checked before use.
