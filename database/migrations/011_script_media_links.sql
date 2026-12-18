USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_script_media_links (
 script_task_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 media_job_id BIGINT UNSIGNED NOT NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(script_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE,
 FOREIGN KEY(media_job_id) REFERENCES orchestrator_media_jobs(id) ON DELETE CASCADE
);
