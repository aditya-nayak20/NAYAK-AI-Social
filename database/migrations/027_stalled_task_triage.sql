USE nayak_ai_social;
-- Phase 88: operator triage record. Does not change orchestrator task status.
CREATE TABLE IF NOT EXISTS orchestrator_stalled_task_triage (
 task_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 decision ENUM('investigating','external_effects_checked','do_not_retry') NOT NULL DEFAULT 'investigating',
 notes VARCHAR(1000) NOT NULL,
 reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_stalled_triage_task FOREIGN KEY(task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;
