<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
function generate_agent_draft(string $agent,string $topic,string $format,array $profile=[],string $revisionFeedback=""): array {
    if (!in_array($agent,['script','seo'],true)) throw new InvalidArgumentException('Unsupported AI agent');
    $url=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
    if (!in_array($url,['http://127.0.0.1:8018','http://localhost:8018'],true)) {
        throw new RuntimeException('AI_API_URL must be the local API on port 8018');
    }
    $token=app_config('APP_WRITE_TOKEN');
    if (strlen($token)<24) throw new RuntimeException('Local write token is not configured');
    $body=json_encode(['agent'=>$agent,'topic'=>$topic,'format'=>$format,'language'=>$profile['language']??'Hindi','niche'=>$profile['niche']??'General','content_instructions'=>$profile['content_instructions']??'','revision_feedback'=>$revisionFeedback],JSON_THROW_ON_ERROR);
    $ch=curl_init($url.'/api/agents/generate');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>110,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
    $response=curl_exec($ch);
    $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($response)||$status!==200||strlen($response)>65536) throw new RuntimeException('Local AI agent unavailable');
    $data=json_decode($response,true,512,JSON_THROW_ON_ERROR);
    if (!is_array($data)||!is_string($data['draft']??null)||trim($data['draft'])==='') {
        throw new RuntimeException('Invalid AI draft');
    }
    return ['draft'=>$data['draft'],'model'=>$data['model']??'unknown','review_required'=>true];
}
