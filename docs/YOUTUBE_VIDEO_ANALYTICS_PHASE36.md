# Phase 36 — Per-video YouTube performance

Open `frontend/pages/analytics/` and choose **Load video metrics** on a connected channel. The endpoint `backend/php/api/orchestrator/youtube_video_analytics.php?channel_id=N` checks the OAuth channel identity and queries YouTube Data API `videos.list` for up to 25 confirmed locally uploaded video IDs. The dashboard displays video title, views, likes, comments, privacy, and processing status when available.

Missing metrics remain unavailable, not zero. Videos that cannot be found through the connected account are marked unavailable. No new database migration or Google OAuth scope is required beyond the existing read-only connection; Google quota and token expiry still apply. Video metrics are current cumulative totals, not daily trends or YouTube Analytics API watch-time/revenue reports. This endpoint is local-only and read-only, with no upload or publishing side effects. Google/Windows integration tests pending.
