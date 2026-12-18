USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_script_scenes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 script_task_id BIGINT UNSIGNED NOT NULL,
 scene_number TINYINT UNSIGNED NOT NULL,
 narration TEXT NOT NULL,
 image_prompt VARCHAR(600) NOT NULL,
 status ENUM('pending_review','approved','rejected') NOT NULL DEFAULT 'pending_review',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_script_scene(script_task_id,scene_number),
 FOREIGN KEY(script_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
