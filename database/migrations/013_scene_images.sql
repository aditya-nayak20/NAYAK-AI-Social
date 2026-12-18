USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_scene_images (
 scene_id BIGINT UNSIGNED PRIMARY KEY,
 status ENUM('generating','generated','approved') NOT NULL,
 filename VARCHAR(100) NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(scene_id) REFERENCES orchestrator_script_scenes(id) ON DELETE CASCADE
);
