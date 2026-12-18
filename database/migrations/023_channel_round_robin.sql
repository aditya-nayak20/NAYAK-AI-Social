USE nayak_ai_social;
-- Phase 80: single transactional cursor serializes channel selection across workers.
CREATE TABLE IF NOT EXISTS orchestrator_channel_dispatch_cursor (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 last_channel_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT IGNORE INTO orchestrator_channel_dispatch_cursor(id,last_channel_id) VALUES(1,0);
