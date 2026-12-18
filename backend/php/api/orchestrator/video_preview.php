<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['media_job_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid media_job_id required'],422);
try{
 $q=db()->prepare("SELECT output_filename FROM orchestrator_media_jobs WHERE id=? AND status='rendered'");
 $q->execute([$id]);$name=$q->fetchColumn();
 if(!is_string($name)||!preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$name))json_response(['error'=>'Rendered video not found'],404);
 $root=realpath(__DIR__.'/../../../../ai_engine/storage/videos');
 if($root===false)json_response(['error'=>'Video storage unavailable'],404);
 $path=$root.DIRECTORY_SEPARATOR.$name;
 if(is_link($path)||!is_file($path)||realpath($path)!==$path)json_response(['error'=>'MP4 missing'],404);
 $size=filesize($path);
 if($size===false||$size<1||$size>200*1024*1024)json_response(['error'=>'Video size outside preview limits'],413);
 $start=0;$end=$size-1;
 $range=$_SERVER['HTTP_RANGE']??'';
 if($range!==''){
  if(!preg_match('/^bytes=(\d+)-(\d*)$/D',$range,$m)){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
  $start=(int)$m[1];$end=$m[2]===''?$end:(int)$m[2];
  if($start>$end||$end>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
  http_response_code(206);header("Content-Range: bytes $start-$end/$size");
 }
 header('Content-Type: video/mp4');header('Accept-Ranges: bytes');header('Content-Length: '.($end-$start+1));
 header('Content-Disposition: inline; filename="'.$name.'"');header('X-Content-Type-Options: nosniff');
 $fh=fopen($path,'rb');if(!$fh)exit;
 fseek($fh,$start);$remaining=$end-$start+1;
 while($remaining>0&&!feof($fh)&&!connection_aborted()){
  $buf=fread($fh,min(65536,$remaining));if($buf===false||$buf==='')break;
  echo $buf;$remaining-=strlen($buf);
 }
 fclose($fh);
}catch(Throwable $e){server_error($e);}
