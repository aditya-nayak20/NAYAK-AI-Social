USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_video_final_reviews (
 media_job_id BIGINT UNSIGNED PRIMARY KEY,
 decision ENUM('approved','rejected') NOT NULL,
 notes VARCHAR(1000) NOT NULL DEFAULT '',
 reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(media_job_id) REFERENCES orchestrator_media_jobs(id) ON DELETE CASCADE
);
