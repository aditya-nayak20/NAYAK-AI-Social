<?php
declare(strict_types=1);
/**
 * Phase 92: read-only execution timeout classification.
 * An expired observation window is NOT a lease and does not authorize takeover.
 */
function classify_task_execution_timeout(array $task,int $activityWarnSeconds=1800,int $runtimeWarnSeconds=3600): array {
 $activity=max(0,(int)($task['seconds_since_activity']??0));
 $runtime=max(0,(int)($task['execution_seconds']??0));
 $stage=(string)($task['execution_stage']??'');
 $fenced=(bool)($task['has_fencing_token']??false);
 $warnings=[];
 if(!$fenced)$warnings[]='legacy_missing_fencing_token';
 if($activity>=$activityWarnSeconds)$warnings[]='activity_checkpoint_overdue';
 if($runtime>=$runtimeWarnSeconds)$warnings[]='execution_runtime_overdue';
 if($stage==='provider_call'&&$activity>=$activityWarnSeconds)$warnings[]='provider_call_may_still_be_running';
 return ['warning_level'=>count($warnings)>=2?'warning':(count($warnings)===1?'info':'normal'),
         'warning_codes'=>$warnings,'operator_review_required'=>count($warnings)>0,
         'safe_to_takeover'=>false,'lease_expired'=>null];
}
