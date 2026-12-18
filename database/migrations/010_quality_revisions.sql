USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_quality_revisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 source_task_id BIGINT UNSIGNED NOT NULL,
 revision_task_id BIGINT UNSIGNED NOT NULL,
 feedback VARCHAR(1000) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_revision_source(source_task_id),
 UNIQUE KEY uniq_revision_task(revision_task_id),
 FOREIGN KEY(source_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE,
 FOREIGN KEY(revision_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
