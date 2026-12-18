USE nayak_ai_social;
-- Phase 97: append-only snapshots, one row per channel/window/snapshot.
CREATE TABLE IF NOT EXISTS channel_health_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 snapshot_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 channel_id BIGINT UNSIGNED NOT NULL,
 window_days TINYINT UNSIGNED NOT NULL,
 score TINYINT UNSIGNED NULL,
 grade VARCHAR(16) NOT NULL,
 total_tasks INT UNSIGNED NOT NULL,
 failed_tasks INT UNSIGNED NOT NULL,
 running_tasks INT UNSIGNED NOT NULL,
 activity_overdue INT UNSIGNED NOT NULL,
 runtime_overdue INT UNSIGNED NOT NULL,
 snapshot_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_health_snapshot_channel (snapshot_id,channel_id),
 INDEX idx_health_channel_window_time (channel_id,window_days,snapshot_at),
 CONSTRAINT fk_health_history_channel FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
) ENGINE=InnoDB;
