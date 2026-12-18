USE nayak_ai_social;
-- Phase 87: one handoff task per source task. Existing schedule_dispatches already
-- has UNIQUE(schedule_id,slot_at) to protect recurring schedule slots.
CREATE TABLE IF NOT EXISTS orchestrator_task_handoffs (
 source_task_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 child_task_id BIGINT UNSIGNED NOT NULL UNIQUE,
 child_agent ENUM('script','seo') NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_handoff_source FOREIGN KEY(source_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE,
 CONSTRAINT fk_handoff_child FOREIGN KEY(child_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;
