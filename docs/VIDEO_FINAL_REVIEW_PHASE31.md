# Phase 31 — Final video quality review and publishing readiness

Apply migration 016 after migration 015. The Production Manager includes a **Final Video Review** section. Rendered videos can be explicitly approved or rejected once, with optional notes (required on rejection). The review decision is stored separately from the media rendering status.

The read-only `publishing_readiness.php` endpoint lists approved rendered files linked to a channel. This is **not** a publishing queue and does not authorize an upload. YouTube upload remains independently opt-in and manual/private in the existing integration; Facebook/Instagram publishing is not implemented here. No automated upload or cross-platform publishing occurs.

The dashboard shows output filenames, not embedded previews; inspect the local MP4 in `ai_engine/storage/videos` before approving. Validate copyright, factual claims, narration, audio sync, content policies and channel identity. Windows end-to-end testing pending.
