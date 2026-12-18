USE nayak_ai_social;
-- Phase 90: one fencing token per claimed task attempt.
-- Existing running tasks have NULL tokens and must be investigated manually.
ALTER TABLE orchestrator_tasks
 ADD COLUMN execution_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
 ADD COLUMN execution_started_at DATETIME NULL DEFAULT NULL,
 ADD INDEX idx_task_execution_token (id,execution_token);
