USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS channel_content_schedules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 topic VARCHAR(300) NOT NULL,
 format_type ENUM('shorts','long') NOT NULL DEFAULT 'shorts',
 interval_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24,
 next_run_at DATETIME NOT NULL,
 enabled TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 INDEX idx_schedule_due(enabled,next_run_at)
);
CREATE TABLE IF NOT EXISTS schedule_dispatches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 schedule_id BIGINT UNSIGNED NOT NULL,
 slot_at DATETIME NOT NULL,
 task_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_schedule_slot(schedule_id,slot_at),
 FOREIGN KEY(schedule_id) REFERENCES channel_content_schedules(id) ON DELETE CASCADE,
 FOREIGN KEY(task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
