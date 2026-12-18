# YouTube private video upload — manually approved

This is a first, **manual-only** upload implementation. It does not publish public videos or run a scheduled worker. It uses the official YouTube Data API v3 resumable upload protocol.

## Prerequisites
- Google Cloud project with YouTube Data API v3 enabled and OAuth client configured.
- Import `database/migrations/004_youtube_uploads.sql`.
- Update `config/.env` with `ENABLE_YOUTUBE_UPLOAD=1` only when ready to test.
- Reconnect the YouTube channel and grant `https://www.googleapis.com/auth/youtube.upload`. Previous read-only tokens are insufficient.
- Render a video using the local Video Studio. This upload prototype only accepts `render_<20 lowercase hex>.mp4` under `storage/videos/`, maximum 100 MB.
- Use the local API to queue a private upload and then explicitly approve that upload by ID. All calls require `X-App-Token` and loopback access.

Queue: `POST backend/php/api/publishing/youtube_queue.php` JSON `{"channel_id":1,"filename":"render_0123456789abcdefabcd.mp4","title":"Test","description":"Original content"}`

Approve: `POST backend/php/api/publishing/youtube_upload.php` JSON `{"upload_id":1,"confirmation":"UPLOAD_PRIVATE"}`.

**Important:** The upload endpoint can transfer a real video to YouTube, privately. Never call it without approval. If an upload fails after the video reaches YouTube, status may be uncertain; check YouTube Studio before trying again. No automatic retries are implemented. YouTube may restrict uploads from unverified API projects. Google quota and platform policies apply. Test only with a channel you own and original/licensed media.
