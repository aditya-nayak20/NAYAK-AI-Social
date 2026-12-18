USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS channel_strategy_pipeline_runs (
 idea_id BIGINT UNSIGNED PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 planner_task_id BIGINT UNSIGNED NOT NULL UNIQUE,
 started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(idea_id) REFERENCES channel_strategy_ideas(id) ON DELETE CASCADE,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 FOREIGN KEY(planner_task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
