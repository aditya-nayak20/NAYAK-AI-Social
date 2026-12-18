USE nayak_ai_social;
-- Phase 91: activity checkpoints, not renewable leases.
ALTER TABLE orchestrator_tasks
 ADD COLUMN execution_activity_at DATETIME NULL DEFAULT NULL,
 ADD COLUMN execution_stage VARCHAR(32) NULL DEFAULT NULL,
 ADD INDEX idx_task_execution_activity (status,execution_activity_at);
