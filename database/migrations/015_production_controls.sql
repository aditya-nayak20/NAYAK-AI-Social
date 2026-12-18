USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS channel_production_controls (
 channel_id BIGINT UNSIGNED PRIMARY KEY,
 paused TINYINT(1) NOT NULL DEFAULT 0,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS production_worker_heartbeats (
 worker_name VARCHAR(60) PRIMARY KEY,
 last_started_at TIMESTAMP NULL,
 last_finished_at TIMESTAMP NULL,
 last_status VARCHAR(24) NOT NULL DEFAULT 'unknown',
 detail VARCHAR(180) NOT NULL DEFAULT ''
);
