<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $q=$pdo->query("SELECT worker_name,last_started_at,last_finished_at,last_status,detail,CASE WHEN last_started_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE,last_started_at,NOW()) ELSE NULL END AS minutes_since_start FROM production_worker_heartbeats ORDER BY worker_name");
 $records=$q->fetchAll();$indexed=[];
 foreach($records as $r)$indexed[(string)$r['worker_name']]=$r;
 $expected=[
  ['name'=>'agent','label'=>'Planner / Script / SEO','interval_minutes'=>5,'instrumented'=>true],
  ['name'=>'schedule','label'=>'Content Scheduler','interval_minutes'=>5,'instrumented'=>true],
  ['name'=>'scene_image','label'=>'Scene Image Generator','interval_minutes'=>15,'instrumented'=>true],
  ['name'=>'video_render','label'=>'Video Render','interval_minutes'=>20,'instrumented'=>true]
 ];
 $out=[];
 foreach($expected as $w){
  $r=$indexed[$w['name']]??null;
  $state='not_instrumented';
  if($w['instrumented']){
   if(!$r)$state='no_heartbeat';
   elseif($r['last_status']==='failed')$state='failed';
   elseif($r['last_status']==='running')$state='running_unverified';
   elseif($r['minutes_since_start']!==null&&(int)$r['minutes_since_start']>$w['interval_minutes']*3)$state='heartbeat_old';
   else $state='recent_heartbeat';
  }
  $out[]=['worker_name'=>$w['name'],'label'=>$w['label'],'expected_interval_minutes'=>$w['interval_minutes'],'health'=>$state,'last_started_at'=>$r['last_started_at']??null,'last_finished_at'=>$r['last_finished_at']??null,'last_status'=>$r['last_status']??null,'detail'=>$r['detail']??null,'minutes_since_start'=>$r['minutes_since_start']===null?null:(int)$r['minutes_since_start']];
 }
 json_response(['workers'=>$out,'read_only'=>true,'note'=>'Heartbeat only reflects last recorded database activity, not actual Windows process or Scheduled Task status. Agent and scheduler report best-effort heartbeats when run with Phase 44 code.','automatic_actions'=>false]);
}catch(Throwable $e){server_error($e);}
