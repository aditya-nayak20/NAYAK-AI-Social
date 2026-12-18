USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS content_drafts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NULL,
 kind ENUM('idea','script','seo') NOT NULL,
 content LONGTEXT NOT NULL,
 model VARCHAR(150) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS publishing_jobs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 platform ENUM('youtube','facebook','instagram') NOT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'pending_review',
 scheduled_at DATETIME NULL,
 external_id VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE
);
