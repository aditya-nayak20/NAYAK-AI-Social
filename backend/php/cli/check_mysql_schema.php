<?php
declare(strict_types=1);
/** Phase 69: CLI-only read-only MySQL integration check. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
require_once __DIR__ . '/../../config/database.php';
$tables = [
 'channels', 'projects', 'orchestrator_tasks', 'orchestrator_events',
 'orchestrator_quality_reviews', 'orchestrator_quality_revisions',
 'orchestrator_media_jobs', 'orchestrator_script_media_links',
 'orchestrator_script_scenes', 'orchestrator_scene_images',
 'orchestrator_scene_image_queue', 'channel_ai_profiles',
 'channel_content_schedules', 'schedule_dispatches',
 'channel_production_controls', 'production_worker_heartbeats',
 'orchestrator_video_final_reviews', 'youtube_connections',
 'youtube_publishing_preparations', 'youtube_private_uploads',
 'channel_strategy_drafts', 'channel_strategy_ideas',
 'channel_strategy_pipeline_runs', 'pipeline_test_runs', 'system_alert_history'
];
try {
 $pdo = db();
 $stmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'");
 $present = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
 $missing = array_values(array_filter($tables, static fn(string $name): bool => !isset($present[$name])));
 $report = ['check'=>'mysql_schema_read_only','connected'=>true,'expected_count'=>count($tables),'present_count'=>count($tables)-count($missing),'missing_tables'=>$missing,'passed'=>count($missing)===0,'no_writes'=>true];
 echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
 exit($missing ? 1 : 0);
} catch (Throwable $e) {
 // Do not expose credentials, DSNs, or raw driver error messages.
 fwrite(STDERR, json_encode(['check'=>'mysql_schema_read_only','passed'=>false,'error'=>'MySQL connection or schema inspection failed; check local PHP/MySQL logs','no_writes'=>true]), PHP_EOL);
 exit(2);
}
