CREATE TABLE IF NOT EXISTS system_alert_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 alert_key VARCHAR(160) NOT NULL,
 alert_type VARCHAR(64) NOT NULL,
 source_name VARCHAR(80) NOT NULL,
 severity ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
 message VARCHAR(500) NOT NULL,
 suggested_action VARCHAR(500) NOT NULL DEFAULT '',
 status ENUM('open','resolved') NOT NULL DEFAULT 'open',
 first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 resolved_at DATETIME NULL,
 UNIQUE KEY uniq_alert_key (alert_key),
 INDEX idx_status_last_seen (status,last_seen_at)
);
