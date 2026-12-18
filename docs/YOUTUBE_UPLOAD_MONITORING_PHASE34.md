# Phase 34 — YouTube Upload Monitoring

No new migration: use Phase 33's `database/migrations/018_youtube_private_uploads.sql`.

The Production Manager now displays private-upload attempts from `youtube_upload_status.php` and supports a manual verification action for confirmed uploaded video IDs. The verification endpoint `youtube_verify_upload.php` requires localhost, X-App-Token and POST `{"media_job_id":123,"confirmation":"VERIFY_YOUTUBE_UPLOAD"}`. It validates the connected Google channel identity, then queries the YouTube videos API and reports privacy, upload and processing status.

**Uncertain or interrupted uploads must not be retried automatically.** Check YouTube Studio and logs. Missing videos from the API do not prove upload failure. A video with an uncertain status and no verified ID cannot be checked through this endpoint.

Phase 34 also fixes the duplicate upload button and a bug where the catch handler did not transition `uploading` to `uncertain`. There is no public publishing or background upload. Live Google and Windows integration tests pending.
