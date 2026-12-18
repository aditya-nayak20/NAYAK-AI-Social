USE nayak_ai_social;
-- Phase 82: per-channel dispatch policy. Queue limit is a dispatch backpressure threshold, not an enqueue rejection.
CREATE TABLE IF NOT EXISTS channel_agent_queue_policies (
 channel_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 priority ENUM('high','normal','low') NOT NULL DEFAULT 'normal',
 max_running TINYINT UNSIGNED NOT NULL DEFAULT 1,
 max_queued SMALLINT UNSIGNED NOT NULL DEFAULT 100,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_agent_queue_policy_channel FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
) ENGINE=InnoDB;
