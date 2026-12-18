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
 $dir=realpath(__DIR__.'/../../../../ai_engine/storage/videos');
 if(!$dir)json_response(['error'=>'Video storage unavailable'],404);
 $file=$dir.DIRECTORY_SEPARATOR.$name;
 if(is_link($file)||!is_file($file)||realpath($file)!==$file)json_response(['error'=>'MP4 missing'],404);
 $bytes=filesize($file);
 if(!$bytes||$bytes>200*1024*1024)json_response(['error'=>'File size invalid or too large'],413);
 $cmd='ffprobe -v error -show_entries format=duration:stream=codec_type,codec_name,width,height -of json '.escapeshellarg($file);
 $output=[];$code=1;exec($cmd.' 2>NUL',$output,$code);
 if($code!==0)json_response(['valid'=>false,'error'=>'ffprobe unavailable or MP4 invalid','size_bytes'=>$bytes],422);
 $meta=json_decode(implode("\n",$output),true);
 if(!is_array($meta))json_response(['valid'=>false,'error'=>'ffprobe metadata invalid'],422);
 $duration=(float)($meta['format']['duration']??0);$streams=$meta['streams']??[];
 $video=null;$audio=false;
 foreach($streams as $stream){if(($stream['codec_type']??'')==='video'&&$video===null)$video=$stream;if(($stream['codec_type']??'')==='audio')$audio=true;}
 $valid=$duration>0&&$video!==null&&(int)($video['width']??0)>0&&(int)($video['height']??0)>0;
 json_response(['valid'=>$valid,'media_job_id'=>$id,'filename'=>$name,'size_bytes'=>$bytes,'duration_seconds'=>round($duration,2),'width'=>$video['width']??null,'height'=>$video['height']??null,'video_codec'=>$video['codec_name']??null,'has_audio'=>$audio,'note'=>'Metadata verification only; human must watch the video.']);
}catch(Throwable $e){server_error($e);}
