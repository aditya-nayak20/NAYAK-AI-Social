USE nayak_ai_social;
-- Optional classification for each existing manual action; no status mutation.
CREATE TABLE IF NOT EXISTS production_audit_action_priority (
 action_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
 escalated TINYINT UNSIGNED NOT NULL DEFAULT 0,
 revision BIGINT UNSIGNED NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL,
 CONSTRAINT fk_action_priority_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS production_audit_action_priority_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 action_id BIGINT UNSIGNED NOT NULL,
 revision BIGINT UNSIGNED NOT NULL,
 previous_priority ENUM('low','normal','high','urgent') NOT NULL,
 new_priority ENUM('low','normal','high','urgent') NOT NULL,
 previous_escalated TINYINT UNSIGNED NOT NULL,
 new_escalated TINYINT UNSIGNED NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 recorded_at DATETIME NOT NULL,
 UNIQUE KEY uq_action_priority_revision (action_id,revision),
 CONSTRAINT fk_action_priority_events_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
