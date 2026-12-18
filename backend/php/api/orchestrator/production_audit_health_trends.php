<?php
declare(strict_types=1);
/** Phase 113: read-only, deterministic comparisons of comparable manual audit snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$channelId=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
$limit=filter_var($_GET['limit']??30,FILTER_VALIDATE_INT);
$sampleLimitRaw=$_GET['sample_limit']??null;
$sampleLimit=$sampleLimitRaw===null||$sampleLimitRaw===''?null:filter_var($sampleLimitRaw,FILTER_VALIDATE_INT);
if($channelId===false||$channelId<1||$limit===false||$limit<2||$limit>100||($sampleLimit!==null&&($sampleLimit===false||$sampleLimit<1||$sampleLimit>500)))json_response(['error'=>'Valid channel_id, limit 2-100 and optional sample_limit 1-500 required'],422);
try{
 $sql="SELECT h.id,h.snapshot_id,h.channel_id,c.name AS channel_name,h.sample_limit,h.reviewed_scripts,h.reviewed_scenes,h.reviewed_images,h.reviewed_videos,h.issues_scripts,h.issues_scenes,h.issues_images,h.issues_videos,h.sampled_at FROM production_audit_health_history h JOIN channels c ON c.id=h.channel_id WHERE h.channel_id=?";
 $params=[$channelId];if($sampleLimit!==null){$sql.=' AND h.sample_limit=?';$params[]=$sampleLimit;}
 $sql.=' ORDER BY h.sampled_at DESC,h.id DESC LIMIT '.(int)$limit;
 $q=db()->prepare($sql);$q->execute($params);$history=$q->fetchAll(PDO::FETCH_ASSOC);
 $points=[];
 foreach(array_reverse($history) as $row){
  $reviewed=0;$issues=0;
  foreach(['scripts','scenes','images','videos'] as $stage){$reviewed+=(int)$row['reviewed_'.$stage];$issues+=(int)$row['issues_'.$stage];}
  $points[]=['snapshot_id'=>$row['snapshot_id'],'sampled_at'=>$row['sampled_at'],'sample_limit'=>(int)$row['sample_limit'],'reviewed'=>$reviewed,'issues'=>$issues,'issue_rate_percent'=>$reviewed>0?round($issues*100/$reviewed,2):null];
 }
 $last=count($points)>0?$points[count($points)-1]:null;
 $previous=count($points)>1?$points[count($points)-2]:null;
 $comparable=$last!==null&&$previous!==null&&$last['sample_limit']===$previous['sample_limit']&&$last['reviewed']>0&&$previous['reviewed']>0;
 $delta=$comparable?round($last['issue_rate_percent']-$previous['issue_rate_percent'],2):null;
 $trend=$delta===null?'insufficient_comparable_data':($delta<0?'fewer_issues_in_sample':($delta>0?'more_issues_in_sample':'unchanged_in_sample'));
 json_response(['channel_id'=>$channelId,'channel_name'=>$history[0]['channel_name']??null,'points'=>$points,'point_count'=>count($points),'latest_vs_previous'=>['comparable'=>$comparable,'issue_rate_delta_percentage_points'=>$delta,'trend'=>$trend],'read_only'=>true,'sampled'=>true,'note'=>'Deterministic comparison of manually recorded global latest-N samples. A matching limit does not guarantee matching populations; trends are not forecasts, compliance scores, or complete coverage.']);
}catch(Throwable $e){server_error($e);}
