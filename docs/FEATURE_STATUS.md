# Feature Status — 26.12.18

## Implemented foundation
- Procedural PHP/MySQL PDO connection and local dashboard APIs.
- Token-protected local write endpoints for channels and projects (API-only).
- FastAPI health, review-first plan endpoint, OpenRouter free-model text draft endpoint.
- Video Studio UI with Plan Video, Generate AI Script, language selector, result copy, loading/error handling.
- Local FFmpeg single-still video renderer (Python function; not yet wired to UI).
- Dashboard stats and channel viewer.
- Schema migration and basic pipeline tests.

## Not yet implemented
- Authentication, channel OAuth and channel creation UI.
- Full 12-agent execution, local image/voice generation, captions and multi-scene editing.
- Publishing, scheduling, retry queues and platform analytics.
- Production-grade authentication, rate limiting and public deployment.

**Safety:** Local development only. The OpenRouter key stays in config/.env. Publishing is disabled. AI draft text must be fact-checked before use.
