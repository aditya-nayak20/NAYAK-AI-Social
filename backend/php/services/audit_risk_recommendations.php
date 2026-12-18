<?php
declare(strict_types=1);
/** Phase 115: deterministic, advisory-only guidance from Phase 114 audit signals. */
function audit_risk_recommendations(array $channel):array{
 $signals=$channel['signals']??[];
 $recommendations=[];
 $add=static function(string $code,string $priority,string $message)use(&$recommendations):void{
  $recommendations[]=['code'=>$code,'priority'=>$priority,'message'=>$message,'automatic_action'=>false];
 };
 if(in_array('no_usable_sample',$signals,true)){
  $add('record_manual_snapshot','review','Run the read-only audit health check, inspect any findings, then explicitly record a manual snapshot with your write token.');
  $add('verify_migrations','review','Check that Phase 108 and Phase 112 migrations are applied before interpreting missing records.');
  return $recommendations;
 }
 if(in_array('elevated_sample_issue_rate',$signals,true)){
  $add('inspect_integrity_findings','high','Open the Review Audit Integrity Checker and investigate flagged review records before making production decisions.');
  $add('check_legacy_visual_events','review','Determine whether missing scene/image audit events predate Phase 108; do not fabricate or silently backfill historical decisions.');
 }
 if(in_array('sample_issue_rate_increase',$signals,true)){
  $add('compare_snapshots','high','Compare dated snapshots and review stage counts; matching sample limits do not guarantee the same underlying records.');
 }
 if(in_array('sample_issues_present',$signals,true)){
  $add('review_flagged_stages','review','Inspect the Script, Scene, Image and Video audit findings and document any confirmed inconsistency for manual follow-up.');
 }
 if(in_array('no_comparable_previous_snapshot',$signals,true)){
  $add('collect_comparable_history','info','After human review, record another manual snapshot using the same sample limit to enable a cautious trend comparison.');
 }
 if(($channel['indicator']??'')==='low_in_sample'){
  $add('continue_manual_review','info','No issue was flagged in this bounded sample. Continue normal human content, copyright and YouTube policy review before any upload.');
 }
 return $recommendations;
}
