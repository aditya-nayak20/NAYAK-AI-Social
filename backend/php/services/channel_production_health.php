<?php
declare(strict_types=1);
/** Phase 95: explainable operational score, not content or YouTube compliance score. */
function channel_production_health_score(array $r): array {
 $total=max(0,(int)($r['total']??0));
 if($total===0)return ['score'=>null,'grade'=>'no_data','reasons'=>['No observed tasks in window'],'method'=>'heuristic_v1'];
 $failed=max(0,(int)($r['failed']??0));
 $running=max(0,(int)($r['running']??0));
 $overdue=max(0,(int)($r['activity_overdue']??0));
 $runtime=max(0,(int)($r['runtime_overdue']??0));
 $provider=max(0,(int)($r['provider_call_overdue']??0));
 $unfenced=max(0,(int)($r['missing_fencing_token']??0));
 $terminal=$failed+max(0,(int)($r['awaiting_review']??0));
 $failurePenalty=$terminal>0?round(40*$failed/$terminal):0;
 $activityPenalty=$running>0?round(20*min($overdue,$running)/$running):0;
 $runtimePenalty=$running>0?round(15*min($runtime,$running)/$running):0;
 $providerPenalty=$running>0?round(15*min($provider,$running)/$running):0;
 $fencingPenalty=$running>0?round(10*min($unfenced,$running)/$running):0;
 $score=max(0,100-$failurePenalty-$activityPenalty-$runtimePenalty-$providerPenalty-$fencingPenalty);
 $reasons=[];
 foreach(['failed_drafts'=>$failurePenalty,'stale_activity'=>$activityPenalty,'long_runtime'=>$runtimePenalty,'provider_call_warning'=>$providerPenalty,'missing_fencing'=>$fencingPenalty] as $reason=>$penalty){
  if($penalty>0)$reasons[]=$reason.' (-'.$penalty.')';
 }
 if(!$reasons)$reasons[]='No penalized conditions in observed tasks';
 return ['score'=>$score,'grade'=>$score>=85?'healthy':($score>=65?'watch':'attention'),'reasons'=>$reasons,'method'=>'heuristic_v1'];
}
