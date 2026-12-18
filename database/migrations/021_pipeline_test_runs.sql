USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS pipeline_test_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NULL,
 test_name VARCHAR(80) NOT NULL DEFAULT 'draft_pipeline_e2e',
 result ENUM('passed','failed','incomplete') NOT NULL,
 planner_task_id BIGINT UNSIGNED NULL,
 script_task_id BIGINT UNSIGNED NULL,
 seo_task_id BIGINT UNSIGNED NULL,
 notes VARCHAR(500) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_pipeline_test_runs_created (created_at),
 INDEX idx_pipeline_test_runs_result (result)
);
