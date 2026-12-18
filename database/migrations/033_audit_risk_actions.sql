USE nayak_ai_social;
-- Phase 116: manual review action tracker with append-only status events.
CREATE TABLE IF NOT EXISTS production_audit_risk_actions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 channel_id BIGINT UNSIGNED NOT NULL,
 recommendation_code VARCHAR(80) NOT NULL,
 source_snapshot_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 status ENUM('open','in_progress','completed','dismissed') NOT NULL DEFAULT 'open',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_audit_actions_channel_status (channel_id,status,id),
 CONSTRAINT fk_audit_actions_channel FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS production_audit_risk_action_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 action_id BIGINT UNSIGNED NOT NULL,
 previous_status VARCHAR(20) NULL,
 new_status ENUM('open','in_progress','completed','dismissed') NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_action_events_action (action_id,id),
 CONSTRAINT fk_audit_action_events_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
