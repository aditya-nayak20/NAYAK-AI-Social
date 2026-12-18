USE nayak_ai_social;
-- Phase 112: manually recorded sampled audit health history.
CREATE TABLE IF NOT EXISTS production_audit_health_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 snapshot_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 channel_id BIGINT UNSIGNED NOT NULL,
 sample_limit SMALLINT UNSIGNED NOT NULL,
 reviewed_scripts INT UNSIGNED NOT NULL DEFAULT 0,
 reviewed_scenes INT UNSIGNED NOT NULL DEFAULT 0,
 reviewed_images INT UNSIGNED NOT NULL DEFAULT 0,
 reviewed_videos INT UNSIGNED NOT NULL DEFAULT 0,
 issues_scripts INT UNSIGNED NOT NULL DEFAULT 0,
 issues_scenes INT UNSIGNED NOT NULL DEFAULT 0,
 issues_images INT UNSIGNED NOT NULL DEFAULT 0,
 issues_videos INT UNSIGNED NOT NULL DEFAULT 0,
 sampled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_audit_health_snapshot_channel (snapshot_id,channel_id),
 INDEX idx_audit_health_channel_time (channel_id,sampled_at,id),
 CONSTRAINT fk_audit_health_channel FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
