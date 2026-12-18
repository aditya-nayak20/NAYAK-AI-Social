USE nayak_ai_social;
-- Phase 112: explicit manual snapshots; append-only through application.
CREATE TABLE IF NOT EXISTS channel_audit_health_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 snapshot_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 channel_id BIGINT UNSIGNED NOT NULL,
 sample_limit SMALLINT UNSIGNED NOT NULL,
 reviewed_scripts INT UNSIGNED NOT NULL,
 reviewed_scenes INT UNSIGNED NOT NULL,
 reviewed_images INT UNSIGNED NOT NULL,
 reviewed_videos INT UNSIGNED NOT NULL,
 issue_scripts INT UNSIGNED NOT NULL,
 issue_scenes INT UNSIGNED NOT NULL,
 issue_images INT UNSIGNED NOT NULL,
 issue_videos INT UNSIGNED NOT NULL,
 snapshot_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_audit_health_snapshot_channel(snapshot_id,channel_id),
 INDEX idx_audit_health_channel_time(channel_id,snapshot_at,id),
 CONSTRAINT fk_audit_health_history_channel FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
