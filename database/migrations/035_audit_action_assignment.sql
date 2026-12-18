USE nayak_ai_social;
-- Manual responsibility labels, not user accounts or executable AI jobs.
CREATE TABLE IF NOT EXISTS production_audit_action_assignments (
 action_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 owner_type ENUM('unassigned','team','agent') NOT NULL,
 owner_label VARCHAR(100) NOT NULL,
 revision BIGINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL,
 CONSTRAINT fk_audit_assignment_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS production_audit_action_assignment_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 action_id BIGINT UNSIGNED NOT NULL,
 revision BIGINT UNSIGNED NOT NULL,
 previous_owner_type ENUM('unassigned','team','agent') NOT NULL,
 previous_owner_label VARCHAR(100) NOT NULL,
 new_owner_type ENUM('unassigned','team','agent') NOT NULL,
 new_owner_label VARCHAR(100) NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 recorded_at DATETIME NOT NULL,
 UNIQUE KEY uq_audit_assignment_revision (action_id,revision),
 CONSTRAINT fk_audit_assignment_events_action FOREIGN KEY(action_id) REFERENCES production_audit_risk_actions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
