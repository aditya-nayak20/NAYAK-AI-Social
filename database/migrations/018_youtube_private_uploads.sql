USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS youtube_private_uploads (
 media_job_id BIGINT UNSIGNED PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 status ENUM('uploading','uploaded','uncertain','failed') NOT NULL DEFAULT 'uploading',
 youtube_video_id VARCHAR(40) NULL,
 error_message VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(media_job_id) REFERENCES orchestrator_media_jobs(id) ON DELETE CASCADE,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE,
 INDEX idx_youtube_upload_status(status,updated_at)
);
