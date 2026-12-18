USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS channel_strategy_drafts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 draft_text TEXT NOT NULL,
 model_name VARCHAR(120) NOT NULL DEFAULT 'unknown',
 status ENUM('pending_review','approved','rejected') NOT NULL DEFAULT 'pending_review',
 review_notes VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at TIMESTAMP NULL,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE,
 INDEX idx_strategy_review(channel_id,status,id)
);
CREATE TABLE IF NOT EXISTS channel_strategy_ideas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 strategy_id BIGINT UNSIGNED NOT NULL,
 channel_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(255) NOT NULL,
 status ENUM('proposed','approved','rejected','converted') NOT NULL DEFAULT 'proposed',
 project_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(strategy_id) REFERENCES channel_strategy_drafts(id) ON DELETE CASCADE,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE,
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE SET NULL,
 INDEX idx_strategy_ideas(strategy_id,status)
);
