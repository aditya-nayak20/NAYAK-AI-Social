<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$prompt=trim((string)($d['prompt']??''));
$aspect=$d['aspect']??'shorts';
$seed=filter_var($d['seed']??42,FILTER_VALIDATE_INT);
if(mb_strlen($prompt)<10||mb_strlen($prompt)>600||!in_array($aspect,['shorts','long'],true)||$seed===false||$seed<0||$seed>2147483647||($d['confirmation']??'')!=='GENERATE_LOCAL_IMAGE')json_response(['error'=>'Valid reviewed prompt and explicit confirmation required'],422);
try{
 $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
 if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))json_response(['error'=>'Local AI URL required'],422);
 $token=app_config('APP_WRITE_TOKEN');
 $ch=curl_init($base.'/api/agents/images/generate');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['prompt'=>$prompt,'aspect'=>$aspect,'seed'=>$seed,'reviewed'=>true],JSON_THROW_ON_ERROR),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>600,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($raw)||strlen($raw)>16384||$code!==200)json_response(['error'=>'Local image generation unavailable; inspect FastAPI logs and model setup'],503);
 $result=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!preg_match('/^ai_[a-f0-9]{24}\.png$/D',(string)($result['filename']??'')))throw new RuntimeException('Invalid generated filename');
 json_response(['image'=>$result,'staged_filename'=>$result['filename'],'publishing_enabled'=>false]);
}catch(Throwable $e){server_error($e);}
