<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['project_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid project_id required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT m.id AS media_job_id,m.output_filename,c.id AS channel_id,c.name AS channel_name,c.platform,c.enabled,c.external_id,r.decision,yp.status AS preparation_status,yp.title,yp.description,yp.tags_json,CASE WHEN yc.channel_id IS NULL THEN 0 ELSE 1 END AS oauth_connected FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id LEFT JOIN youtube_publishing_preparations yp ON yp.media_job_id=m.id LEFT JOIN youtube_connections yc ON yc.channel_id=c.id AND yc.google_channel_id=c.external_id WHERE m.project_id=? AND m.status='rendered' ORDER BY m.id DESC LIMIT 30");
 $q->execute([$id]);$items=[];
 foreach($q->fetchAll() as $row){
  $validName=is_string($row['output_filename'])&&preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$row['output_filename'])===1;
  $youtube=$row['platform']==='youtube';$approved=$row['decision']==='approved';$enabled=(int)$row['enabled']===1;$connected=(int)$row['oauth_connected']===1;
  $title=trim((string)($row['title']??''));$description=(string)($row['description']??'');
  $metadata=$youtube&&mb_strlen($title)>=3&&mb_strlen($title)<=100&&mb_strlen($description)<=5000;
  $checks=[
   ['name'=>'Rendered MP4 filename recorded','passed'=>$validName],
   ['name'=>'Final human video approval','passed'=>$approved],
   ['name'=>'YouTube channel selected','passed'=>$youtube],
   ['name'=>'Channel enabled','passed'=>$enabled],
   ['name'=>'Matching YouTube OAuth connection','passed'=>$connected],
   ['name'=>'YouTube title and description metadata','passed'=>$metadata],
   ['name'=>'Private-only preparation marked ready','passed'=>$row['preparation_status']==='ready']
  ];
  $ready=!in_array(false,array_column($checks,'passed'),true);
  $items[]=['media_job_id'=>(int)$row['media_job_id'],'channel_name'=>$row['channel_name'],'platform'=>$row['platform'],'final_review'=>$row['decision'],'preparation_status'=>$row['preparation_status'],'checks'=>$checks,'ready_for_manual_private_upload_review'=>$ready,'automatic_upload'=>false];
 }
 json_response(['videos'=>$items,'automatic_upload'=>false,'note'=>'Readiness is database metadata only. Does not verify OAuth token freshness, MP4 playback, YouTube policies, or live upload permissions.']);
}catch(Throwable $e){server_error($e);}
