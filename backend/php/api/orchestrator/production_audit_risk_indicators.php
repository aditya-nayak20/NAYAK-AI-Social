<?php
declare(strict_types=1);
/** Phase 114: descriptive risk signals from latest manual sampled audit snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/audit_risk_recommendations.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>200)json_response(['error'=>'limit must be 1-200 channels'],422);
try{
 $pdo=db();
 $channels=$pdo->query('SELECT id,name FROM channels ORDER BY id ASC LIMIT '.(int)$limit)->fetchAll(PDO::FETCH_ASSOC);
 $lookup=$pdo->prepare('SELECT id,snapshot_id,sample_limit,sampled_at,reviewed_scripts,reviewed_scenes,reviewed_images,reviewed_videos,issues_scripts,issues_scenes,issues_images,issues_videos FROM production_audit_health_history WHERE channel_id=? ORDER BY sampled_at DESC,id DESC LIMIT 20');
 $result=[];
 foreach($channels as $channel){
  $lookup->execute([(int)$channel['id']]);$rows=$lookup->fetchAll(PDO::FETCH_ASSOC);
  $points=[];
  foreach($rows as $row){
   $reviewed=0;$issues=0;
   foreach(['scripts','scenes','images','videos'] as $stage){$reviewed+=(int)$row['reviewed_'.$stage];$issues+=(int)$row['issues_'.$stage];}
   $points[]=['snapshot_id'=>$row['snapshot_id'],'sample_limit'=>(int)$row['sample_limit'],'sampled_at'=>$row['sampled_at'],'reviewed'=>$reviewed,'issues'=>$issues,'rate'=>$reviewed>0?round(100*$issues/$reviewed,2):null];
  }
  $latest=$points[0]??null;$previous=null;
  if($latest!==null){foreach(array_slice($points,1) as $candidate){if($candidate['sample_limit']===$latest['sample_limit']&&$candidate['reviewed']>0){$previous=$candidate;break;}}}
  $delta=$latest!==null&&$previous!==null&&$latest['rate']!==null?round($latest['rate']-$previous['rate'],2):null;
  $signals=[];
  if($latest===null||$latest['reviewed']===0)$signals[]='no_usable_sample';
  else{
   if($latest['issues']>=5||$latest['rate']>=10)$signals[]='elevated_sample_issue_rate';
   elseif($latest['issues']>0)$signals[]='sample_issues_present';
   if($delta!==null&&$delta>=5)$signals[]='sample_issue_rate_increase';
   if($delta===null)$signals[]='no_comparable_previous_snapshot';
  }
  $level=in_array('no_usable_sample',$signals,true)?'unknown':(in_array('elevated_sample_issue_rate',$signals,true)||in_array('sample_issue_rate_increase',$signals,true)?'high':(in_array('sample_issues_present',$signals,true)?'watch':'low_in_sample'));
  $item=['channel_id'=>(int)$channel['id'],'channel_name'=>$channel['name'],'indicator'=>$level,'signals'=>$signals,'latest'=>$latest,'previous_comparable'=>$previous,'issue_rate_delta_percentage_points'=>$delta];
  $item['recommendations']=audit_risk_recommendations($item);
  $result[]=$item;
 }
 json_response(['channels'=>$result,'returned_count'=>count($result),'read_only'=>true,'predictive_model'=>false,'recommendations_advisory_only'=>true,'sampled'=>true,'thresholds'=>['high_if_issues_at_least'=>5,'high_if_issue_rate_percent_at_least'=>10,'high_if_rate_increase_percentage_points_at_least'=>5],'note'=>'Heuristic triage indicators from manually recorded bounded global samples. Low does not mean compliant or safe to publish. No automatic actions.']);
}catch(Throwable $e){server_error($e);}
