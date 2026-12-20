# Phase 126 — AI Research & Topic Discovery

Two explicit, independent modes in `frontend/pages/topic-research/`:
- Public YouTube search: one search.list request and, when there are results, one videos.list request. Up to 25 results, 1–90 days, region, language relevance, view count/relevance/date order. Displays raw public titles, channel, date and views in source search order; absent metadata is unavailable. No derived metrics, keyword volumes, competitor scores, scraping, API data persistence or model ingestion. This is a sample, not a global trending chart.
- AI brainstorming: existing OpenRouter free-model provider generates original topic ideas, search phrases and research questions from the user-entered niche only. Not a verified research report or trend prediction.

Setup: enable YouTube Data API v3 in Google Cloud, create a restricted API key and configure YOUTUBE_DATA_API_KEY in local config/.env. Also configure OPENROUTER_API_KEY and an explicitly free OPENROUTER_MODEL for AI mode. Restart local FastAPI on loopback. Enter local APP_WRITE_TOKEN in UI per request. No paid fallback, no unattended requests, no uploads or database migration. YouTube quota and free-model availability apply. Follow Google API policies; do not expose this development app to the internet.

Official docs: https://developers.google.com/youtube/data/reference/rest/v3/search/list ; https://developers.google.com/youtube/data/reference/rest/v3/videos/list ; https://developers.google.com/youtube/terms/developer-policies .

Tests: `python scripts/tests/check_topic_research.py`; PHP lint and real Google/OpenRouter/XAMPP checks remain local setup tasks.
