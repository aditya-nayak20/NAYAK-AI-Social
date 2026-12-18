# Phase 64 — Video Publishing Readiness Dashboard

Project-scoped, read-only YouTube **private** upload readiness checklist in Pipeline Monitor. Checks rendered MP4 filename, final human approval, YouTube channel, enabled channel, matching OAuth connection record, title/description bounds, and private preparation status `ready`.

This does **not** validate MP4 playback, token expiry, YouTube API permissions, policy compliance, copyright, made-for-kids classification or actual upload availability. It never uploads or publishes. Use the existing manual YouTube preparation endpoint to edit metadata and the existing separately gated manual private upload flow if appropriate. No new migration; requires migrations 016–018. Windows live testing pending.
