USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS youtube_publishing_preparations (
 media_job_id BIGINT UNSIGNED PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 tags_json TEXT NOT NULL,
 privacy_status ENUM('private') NOT NULL DEFAULT 'private',
 status ENUM('draft','ready') NOT NULL DEFAULT 'draft',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(media_job_id) REFERENCES orchestrator_media_jobs(id) ON DELETE CASCADE,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
);
