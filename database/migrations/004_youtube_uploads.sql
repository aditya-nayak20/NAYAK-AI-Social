USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS youtube_uploads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 filename VARCHAR(100) NOT NULL,
 title VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 status ENUM('pending_review','uploading','uploaded','failed') NOT NULL DEFAULT 'pending_review',
 youtube_video_id VARCHAR(80) NULL,
 error_message VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
);
