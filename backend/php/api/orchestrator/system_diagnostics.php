<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
function diagnostic(string $name,string $state,string $detail): array{return ['name'=>$name,'status'=>$state,'detail'=>$detail];}
$checks=[];
$checks[]=diagnostic('Apache / PHP','ok','PHP '.PHP_VERSION.' serving localhost request');
$checks[]=diagnostic('PHP cURL',extension_loaded('curl')?'ok':'missing',extension_loaded('curl')?'HTTP client extension available':'Enable PHP cURL extension');
$checks[]=diagnostic('PHP PDO MySQL',extension_loaded('pdo_mysql')?'ok':'missing',extension_loaded('pdo_mysql')?'MySQL PDO driver available':'Enable pdo_mysql');
try{
 $pdo=db();$pdo->query('SELECT 1');
 $checks[]=diagnostic('MySQL','ok','Database connection successful');
 try{$pdo->query('SELECT 1 FROM production_worker_heartbeats LIMIT 1');$checks[]=diagnostic('Worker heartbeat table','ok','Migration 015 table available');}
 catch(Throwable $e){$checks[]=diagnostic('Worker heartbeat table','missing','Import migration 015');}
}catch(Throwable $e){error_log('[NAYAK diagnostics mysql] '.$e->getMessage());$checks[]=diagnostic('MySQL','unavailable','Check XAMPP MySQL service and DB configuration');}
$checks[]=diagnostic('APP_WRITE_TOKEN',strlen(app_config('APP_WRITE_TOKEN'))>=24?'configured':'missing','Local write authorization token '.(strlen(app_config('APP_WRITE_TOKEN'))>=24?'configured':'not configured'));
$checks[]=diagnostic('OpenRouter key',app_config('OPENROUTER_API_KEY')!==''?'configured':'missing','Text AI credential '.(app_config('OPENROUTER_API_KEY')!==''?'configured':'not configured').'; model and quota not tested');
$checks[]=diagnostic('OpenRouter model',app_config('OPENROUTER_MODEL')!==''?'configured':'missing','Configured model presence only; provider not contacted');
$checks[]=diagnostic('YouTube upload',app_config('ENABLE_YOUTUBE_UPLOAD','0')==='1'?'opt_in_enabled':'disabled','Manual private-upload feature flag; not evidence of OAuth validity');
$ai='unavailable';
if(extension_loaded('curl')){
 $ch=curl_init('http://127.0.0.1:8018/health');
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>3,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Accept: application/json']]);
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($code===200&&is_string($raw)&&strlen($raw)<2048){$data=json_decode($raw,true);if(($data['status']??null)==='ok')$ai='ok';}
}
$checks[]=diagnostic('FastAPI localhost',$ai,$ai==='ok'?'Health endpoint responded on 127.0.0.1:8018':'Start FastAPI on configured localhost port 8018');
$ffmpeg=trim(app_config('FFMPEG_BIN',''));
$checks[]=diagnostic('FFmpeg path',$ffmpeg!==''&&is_file($ffmpeg)?'configured':'not_verified','No executable launched. Check FFmpeg installation and renderer configuration manually');
json_response(['checks'=>$checks,'read_only'=>true,'checked_at'=>gmdate('c'),'note'=>'Configuration and health checks only. No AI generation, file modification, media rendering or publishing. No secrets returned.']);
