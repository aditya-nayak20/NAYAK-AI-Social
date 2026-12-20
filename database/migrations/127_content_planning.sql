-- Apply after the existing orchestrator and queue-capacity migrations.
CREATE TABLE IF NOT EXISTS editorial_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 topic VARCHAR(150) NOT NULL,
 topic_hash CHAR(64) CHARACTER SET ascii NOT NULL,
 format_type ENUM('shorts','long') NOT NULL,
 language ENUM('Hindi','English','Rajasthani') NOT NULL,
 status ENUM('pending','generating','failed','review','approved','rejected') NOT NULL DEFAULT 'pending',
 draft TEXT NULL, model VARCHAR(150) NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 generation_token CHAR(32) CHARACTER SET ascii NULL,
 lease_until DATETIME NULL,
 planner_task_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY unique_topic(project_id,topic_hash,format_type,language),
 UNIQUE KEY unique_handoff(planner_task_id),
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE RESTRICT,
 FOREIGN KEY(planner_task_id) REFERENCES orchestrator_tasks(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS editorial_plan_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(32) NOT NULL,
 detail VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(plan_id) REFERENCES editorial_plans(id) ON DELETE RESTRICT,
 INDEX(plan_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
