USE nayak_ai_social;
-- Phase 86: idempotent manual Planner submission receipts.
CREATE TABLE IF NOT EXISTS orchestrator_task_idempotency (
 idempotency_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
 request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 task_id BIGINT UNSIGNED NOT NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_orchestrator_idempotency_task FOREIGN KEY(task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;
