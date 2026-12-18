USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_media_jobs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 narration TEXT NOT NULL,
 images_json TEXT NOT NULL,
 captions_json TEXT NOT NULL,
 format_type ENUM('shorts','long') NOT NULL DEFAULT 'shorts',
 voice_language ENUM('hi','en') NOT NULL DEFAULT 'hi',
 scene_seconds TINYINT UNSIGNED NOT NULL DEFAULT 5,
 status ENUM('pending_review','approved','running','rendered','failed') NOT NULL DEFAULT 'pending_review',
 output_filename VARCHAR(100) NULL,
 error_message VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 INDEX idx_media_status(status,id)
);
