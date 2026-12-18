<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$checks=[];
$checks[]=['name'=>'PHP runtime','passed'=>PHP_VERSION_ID>=80100];
$checks[]=['name'=>'PHP cURL','passed'=>extension_loaded('curl')];
$checks[]=['name'=>'PDO MySQL','passed'=>extension_loaded('pdo_mysql')];
try{
 $pdo=db();$pdo->query('SELECT 1');
 $checks[]=['name'=>'MySQL connectivity','passed'=>true];
 $required=['orchestrator_tasks','orchestrator_events','orchestrator_quality_reviews','channel_strategy_drafts','channel_strategy_ideas','channel_strategy_pipeline_runs','production_worker_heartbeats'];
 $stmt=$pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
 foreach($required as $table){$stmt->execute([$table]);$checks[]=['name'=>'Table '.$table,'passed'=>(int)$stmt->fetchColumn()===1];}
}catch(Throwable $e){error_log('[NAYAK smoke readiness] '.$e->getMessage());$checks[]=['name'=>'MySQL connectivity','passed'=>false];}
$passed=count(array_filter($checks,static fn(array $c):bool=>$c['passed']));
json_response(['checks'=>$checks,'passed'=>$passed,'total'=>count($checks),'read_only'=>true,'publishing_enabled'=>false,'note'=>'Readiness is structural only; no AI, FFmpeg or Google API execution.']);
