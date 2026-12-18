USE nayak_ai_social;
-- Phase 108: append-only records for future manual scene/image review decisions.
CREATE TABLE IF NOT EXISTS orchestrator_visual_review_audit (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 review_kind ENUM('scene','image') NOT NULL,
 scene_id BIGINT UNSIGNED NOT NULL,
 decision ENUM('approved','rejected') NOT NULL,
 notes VARCHAR(1000) NULL,
 recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_visual_review_scene (scene_id,id),
 INDEX idx_visual_review_kind_time (review_kind,recorded_at),
 CONSTRAINT fk_visual_review_scene FOREIGN KEY(scene_id) REFERENCES orchestrator_script_scenes(id) ON DELETE RESTRICT
);
