# Manual YouTube upload dashboard

Open `http://localhost/NAYAK_AI_Social/frontend/pages/publishing/`.

Requirements: complete Google OAuth setup, reconnect YouTube with upload scope, import `database/migrations/004_youtube_uploads.sql`, and set `ENABLE_YOUTUBE_UPLOAD=1` in local `config/.env` **only when ready to upload**.

1. Render a video in Video Studio and note its filename under `storage/videos/`.
2. Select a connected YouTube channel, provide MP4 filename, title, description and local write token.
3. Add to review queue. This does **not** upload.
4. Verify the details, click **Upload Private**, and explicitly confirm.
5. Wait for the upload request to finish. The page shows the result and a YouTube Studio link.

Uploads are private only. A failed or timed-out upload can have an uncertain remote result: check YouTube Studio before retrying. No automatic retries or scheduler run. Keep the XAMPP server local and never commit OAuth secrets or the write token.
