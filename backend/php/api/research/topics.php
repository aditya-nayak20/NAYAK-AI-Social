<?php
declare(strict_types=1);
/** Explicit user-requested public discovery or AI brainstorming. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();
$d=request_json();$operation=$d['operation']??null;
if(!in_array($operation,['discover','ideas'],true)||($d['confirmation']??null)!=='RESEARCH_TOPICS')
 json_response(['error'=>'Invalid operation or confirmation'],422);
$topic=$d['topic']??null;$language=$d['language']??'Hindi';$format=$d['format']??'shorts';
if(!is_string($topic)||trim($topic)===''||strlen($topic)>600||!in_array($language,['Hindi','English','Rajasthani'],true)||!in_array($format,['shorts','long'],true))
 json_response(['error'=>'Valid topic, language and format required'],422);
if($operation==='discover'){
 $days=filter_var($d['days']??30,FILTER_VALIDATE_INT);$region=$d['region']??'IN';$order=$d['order']??'viewCount';
 if($days===false||$days<1||$days>90||!is_string($region)||!preg_match('/^[A-Z]{2}$/D',$region)||!in_array($order,['viewCount','relevance','date'],true))
  json_response(['error'=>'Invalid research filters'],422);
 $body=['query'=>trim($topic),'days'=>$days,'region'=>$region,'language'=>$language==='English'?'en':'hi','order'=>$order];
}else{$body=['niche'=>trim($topic),'language'=>$language,'format'=>$format];}
try{
 $url=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
 if(!in_array($url,['http://127.0.0.1:8018','http://localhost:8018'],true))json_response(['error'=>'AI API must be local'],503);
 $ch=curl_init($url.'/api/research/'.$operation);
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>110,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.app_config('APP_WRITE_TOKEN')]]);
 $response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($response)||strlen($response)>262144)json_response(['error'=>'Research service unavailable'],502);
 $data=json_decode($response,true);
 if($status!==200){
  $detail=is_array($data)&&is_string($data['detail']??null)?$data['detail']:'Research service unavailable';
  json_response(['error'=>$detail],in_array($status,[422,503,502],true)?$status:502);
 }
 if(!is_array($data)||($data['publishing_enabled']??null)!==false||($data['review_required']??null)!==true)json_response(['error'=>'Invalid research result'],502);
 json_response($data);
}catch(Throwable $e){server_error($e);}
