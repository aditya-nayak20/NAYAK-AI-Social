USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS orchestrator_quality_reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 task_id BIGINT UNSIGNED NOT NULL,
 status ENUM('needs_review','rejected','approved') NOT NULL DEFAULT 'needs_review',
 score TINYINT UNSIGNED NOT NULL DEFAULT 0,
 warnings_json TEXT NOT NULL,
 checked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at TIMESTAMP NULL,
 UNIQUE KEY uq_quality_task(task_id),
 FOREIGN KEY(task_id) REFERENCES orchestrator_tasks(id) ON DELETE CASCADE
);
