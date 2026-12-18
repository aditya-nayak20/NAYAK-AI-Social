USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_scene_image_queue (
 scene_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 status ENUM('queued','running','completed','failed') NOT NULL DEFAULT 'queued',
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 error_message VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(scene_id) REFERENCES orchestrator_script_scenes(id) ON DELETE CASCADE,
 INDEX idx_queue_status(status,created_at)
);
