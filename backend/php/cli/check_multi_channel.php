<?php
declare(strict_types=1);
/** Phase 74: CLI-only, read-only multi-channel queue/profile audit. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
require_once __DIR__ . '/../../config/database.php';
try {
 $pdo = db();
 $sql = "SELECT c.id, c.name, c.platform, c.enabled,
                cp.channel_id AS profile_id, cp.language, cp.video_format, cp.voice_language,
                cp.scene_seconds, COALESCE(pc.paused,0) AS paused,
                (SELECT COUNT(*) FROM projects p WHERE p.channel_id=c.id) AS project_count,
                (SELECT COUNT(*) FROM orchestrator_tasks t
                   JOIN projects p ON p.id=t.project_id
                   WHERE p.channel_id=c.id AND t.status='queued') AS queued_count,
                (SELECT COUNT(*) FROM orchestrator_tasks t
                   JOIN projects p ON p.id=t.project_id
                   WHERE p.channel_id=c.id AND t.status='failed') AS failed_count
         FROM channels c
         LEFT JOIN channel_ai_profiles cp ON cp.channel_id=c.id
         LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id
         ORDER BY c.id";
 $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
 $issues = [];
 $channels = [];
 foreach ($rows as $r) {
  $id = (int)$r['id'];
  $enabled = (int)$r['enabled'] === 1;
  $profile = $r['profile_id'] !== null;
  $paused = (int)$r['paused'] === 1;
  if ($enabled && !$profile) $issues[] = ['channel_id'=>$id,'code'=>'ENABLED_CHANNEL_PROFILE_MISSING'];
  if ($profile && (!in_array($r['language'],['Hindi','English','Rajasthani'],true)
    || !in_array($r['video_format'],['shorts','long'],true)
    || !in_array($r['voice_language'],['hi','en'],true)
    || (int)$r['scene_seconds'] < 2 || (int)$r['scene_seconds'] > 30)) {
   $issues[] = ['channel_id'=>$id,'code'=>'INVALID_AI_PROFILE'];
  }
  if ($paused && (int)$r['queued_count'] > 0) {
   // Queued tasks may remain while paused; this is informational, not a failure.
   $issues[] = ['channel_id'=>$id,'code'=>'PAUSED_WITH_QUEUED_TASKS','severity'=>'info'];
  }
  $channels[] = [
   'id'=>$id,'name'=>$r['name'],'platform'=>$r['platform'],
   'enabled'=>$enabled,'paused'=>$paused,'has_ai_profile'=>$profile,
   'language'=>$r['language'],'format'=>$r['video_format'],
   'projects'=>(int)$r['project_count'],'queued'=>(int)$r['queued_count'],
   'failed'=>(int)$r['failed_count']
  ];
 }
 $errors = count(array_filter($issues, static fn(array $i): bool => ($i['severity'] ?? 'error') === 'error'));
 $report = ['check'=>'multi_channel_read_only','channels_count'=>count($channels),
  'enabled_count'=>count(array_filter($channels,static fn(array $c):bool=>$c['enabled'])),
  'channels'=>$channels,'issues'=>$issues,'passed'=>$errors===0,'no_writes'=>true];
 echo json_encode($report, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),PHP_EOL;
 exit($errors ? 1 : 0);
} catch (Throwable $e) {
 fwrite(STDERR, json_encode(['check'=>'multi_channel_read_only','passed'=>false,
  'error'=>'Database schema or connection unavailable; check local logs','no_writes'=>true]),PHP_EOL);
 exit(2);
}
