USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS youtube_upload_attempts (
 media_job_id BIGINT UNSIGNED PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 status ENUM('started','uploaded','failed','uncertain') NOT NULL DEFAULT 'started',
 youtube_video_id VARCHAR(100) NULL,
 error_message VARCHAR(255) NULL,
 started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at TIMESTAMP NULL,
 FOREIGN KEY(media_job_id) REFERENCES orchestrator_media_jobs(id) ON DELETE CASCADE,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
);
