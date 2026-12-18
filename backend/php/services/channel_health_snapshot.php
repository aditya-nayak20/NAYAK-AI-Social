<?php
declare(strict_types=1);
require_once __DIR__.'/channel_production_health.php';
require_once __DIR__.'/channel_health_recommendations.php';
/** Shared Phase 97 channel-health snapshot computation. No writes. */
function calculate_channel_health_snapshot(PDO $pdo,int $days):array{
 if($days<1||$days>90)throw new InvalidArgumentException('days must be 1-90');
 $start=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->modify('-'.($days-1).' days')->format('Y-m-d 00:00:00');
 $sql="SELECT c.id AS channel_id,c.name AS channel_name,c.enabled,
 COUNT(t.id) AS total,
 COALESCE(SUM(t.status='failed'),0) AS failed,
 COALESCE(SUM(t.status='awaiting_review'),0) AS awaiting_review,
 COALESCE(SUM(t.status='running'),0) AS running,
 COALESCE(SUM(t.status='queued'),0) AS queued,
 COALESCE(SUM(t.status='running' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=1800),0) AS activity_overdue,
 COALESCE(SUM(t.status='running' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=3600),0) AS runtime_overdue,
 COALESCE(SUM(t.status='running' AND t.execution_stage='provider_call' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=1800),0) AS provider_call_overdue,
 COALESCE(SUM(t.status='running' AND t.execution_token IS NULL),0) AS missing_fencing_token
 FROM channels c LEFT JOIN projects p ON p.channel_id=c.id
 LEFT JOIN orchestrator_tasks t ON t.project_id=p.id AND t.created_at>=? AND t.agent IN ('planner','script','seo')
 GROUP BY c.id,c.name,c.enabled ORDER BY c.id";
 $q=$pdo->prepare($sql);$q->execute([$start]);
 $out=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
  foreach(['channel_id','enabled','total','failed','awaiting_review','running','queued','activity_overdue','runtime_overdue','provider_call_overdue','missing_fencing_token'] as $key)$r[$key]=(int)$r[$key];
  $r['health']=channel_production_health_score($r);
  $r['recommendations']=channel_health_recommendations($r);
  $out[]=$r;
 }

 return $out;
}
