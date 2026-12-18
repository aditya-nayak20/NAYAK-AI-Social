USE nayak_ai_social;
-- Explicit UTC deadlines and on-demand local reminder settings.
CREATE TABLE IF NOT EXISTS production_audit_action_deadlines (
 action_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 due_at DATETIME NULL,
 reminder_hours SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 revision BIGINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL,
 CONSTRAINT fk_audit_deadline_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS production_audit_action_deadline_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 action_id BIGINT UNSIGNED NOT NULL,
 revision BIGINT UNSIGNED NOT NULL,
 previous_due_at DATETIME NULL,
 new_due_at DATETIME NULL,
 previous_reminder_hours SMALLINT UNSIGNED NOT NULL,
 new_reminder_hours SMALLINT UNSIGNED NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 recorded_at DATETIME NOT NULL,
 UNIQUE KEY uq_audit_deadline_revision (action_id,revision),
 CONSTRAINT fk_audit_deadline_events_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
