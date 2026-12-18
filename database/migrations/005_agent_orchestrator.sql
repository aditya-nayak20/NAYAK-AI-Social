USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 agent ENUM('planner','script','voice','editor','quality','seo') NOT NULL,
 topic VARCHAR(300) NOT NULL,
 format_type ENUM('shorts','long') NOT NULL DEFAULT 'shorts',
 status ENUM('queued','running','awaiting_review','failed') NOT NULL DEFAULT 'queued',
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 2,
 result_json LONGTEXT NULL,
 error_message VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 INDEX idx_task_status(status,created_at)
);
CREATE TABLE IF NOT EXISTS orchestrator_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 task_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(40) NOT NULL,
 detail VARCHAR(255) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
