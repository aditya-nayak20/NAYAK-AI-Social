<?php
declare(strict_types=1);
/** Phase 96: deterministic, read-only operator recommendations. */
function channel_health_recommendations(array $c): array {
 $out=[];
 $add=static function(string $code,string $priority,string $title,string $action)use(&$out):void{
  $out[]=['code'=>$code,'priority'=>$priority,'title'=>$title,'recommended_action'=>$action,'automatic_action'=>false];
 };
 if((int)($c['total']??0)===0){
  $add('no_data','info','No observed AI tasks','Verify the channel is configured, then manually create a test draft and inspect the pipeline.');
  return $out;
 }
 if((int)($c['enabled']??0)===0)$add('channel_disabled','info','Channel disabled','Confirm whether this channel should remain disabled; do not automatically enable it.');
 if((int)($c['failed']??0)>0)$add('failed_tasks','high','Investigate failed drafts','Inspect task error logs and provider quota; retry only individually after checking external effects and existing retry protections.');
 if((int)($c['provider_call_overdue']??0)>0)$add('provider_call_overdue','high','Provider call may still be running','Inspect the worker process, HTTP request and provider response before any quarantine; never assume the call has stopped.');
 if((int)($c['missing_fencing_token']??0)>0)$add('missing_fencing_token','high','Running task lacks fencing token','Check whether this is a legacy in-flight task from before migration 028; do not reset or take it over automatically.');
 if((int)($c['activity_overdue']??0)>0)$add('activity_overdue','medium','Old execution checkpoint','Review Phase 91 execution stage and logs; checkpoint age is not proof of a dead worker.');
 if((int)($c['runtime_overdue']??0)>0)$add('runtime_overdue','medium','Long-running execution','Check provider timeout settings and worker logs; do not automatically cancel or restart.');
 if((int)($c['queued']??0)>0 && (int)($c['running']??0)===0)$add('queued_without_running','info','Queued tasks with no running work','Check scheduler/agent worker status and channel pause or queue policy before manually dispatching.');
 if(!$out)$add('no_current_findings','info','No immediate task-health findings','Continue manual quality review and verify originality and YouTube policy compliance before any upload.');
 return $out;
}
