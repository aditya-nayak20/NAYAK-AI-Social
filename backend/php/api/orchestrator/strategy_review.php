<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
try {
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();$id=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  if(!$id||$id<1)json_response(['error'=>'Valid channel required'],422);
  $q=$pdo->prepare('SELECT id,channel_id,draft_text,model_name,status,review_notes,created_at,reviewed_at FROM channel_strategy_drafts WHERE channel_id=? ORDER BY id DESC LIMIT 30');$q->execute([$id]);
  $drafts=$q->fetchAll();
  $q=$pdo->prepare('SELECT i.id,i.strategy_id,i.title,i.status,i.project_id FROM channel_strategy_ideas i WHERE i.channel_id=? ORDER BY i.id DESC LIMIT 100');$q->execute([$id]);
  json_response(['drafts'=>$drafts,'ideas'=>$q->fetchAll(),'automatic_publishing'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $action=(string)($d['action']??'');$confirmation=(string)($d['confirmation']??'');
 if($action==='save'){
  $channel=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);$draft=trim((string)($d['draft']??''));$model=mb_substr(trim((string)($d['model']??'unknown')),0,120);
  if(!$channel||$channel<1||mb_strlen($draft)<20||mb_strlen($draft)>10000||$confirmation!=='SAVE_STRATEGY_DRAFT')json_response(['error'=>'Invalid draft or confirmation'],422);
  $q=$pdo->prepare('SELECT id FROM channels WHERE id=?');$q->execute([$channel]);if(!$q->fetch())json_response(['error'=>'Channel not found'],404);
  $q=$pdo->prepare('INSERT INTO channel_strategy_drafts(channel_id,draft_text,model_name) VALUES(?,?,?)');$q->execute([$channel,$draft,$model]);
  json_response(['strategy_id'=>(int)$pdo->lastInsertId(),'status'=>'pending_review'],201);
 }
 if($action==='review'){
  $id=filter_var($d['strategy_id']??null,FILTER_VALIDATE_INT);$decision=(string)($d['decision']??'');$notes=trim((string)($d['notes']??''));
  if(!$id||!in_array($decision,['approved','rejected'],true)||mb_strlen($notes)>1000||($decision==='rejected'&&$notes==='')||$confirmation!=='REVIEW_STRATEGY')json_response(['error'=>'Invalid strategy review'],422);
  $q=$pdo->prepare("UPDATE channel_strategy_drafts SET status=?,review_notes=?,reviewed_at=NOW() WHERE id=? AND status='pending_review'");$q->execute([$decision,$notes,$id]);
  if($q->rowCount()!==1)json_response(['error'=>'Pending strategy not found'],409);
  json_response(['strategy_id'=>$id,'status'=>$decision]);
 }
 if($action==='propose_idea'){
  $id=filter_var($d['strategy_id']??null,FILTER_VALIDATE_INT);$title=trim((string)($d['title']??''));
  if(!$id||mb_strlen($title)<3||mb_strlen($title)>255||$confirmation!=='PROPOSE_REVIEWED_IDEA')json_response(['error'=>'Invalid proposed title'],422);
  $q=$pdo->prepare("SELECT channel_id FROM channel_strategy_drafts WHERE id=? AND status='approved'");$q->execute([$id]);$channel=$q->fetchColumn();
  if(!$channel)json_response(['error'=>'Approve strategy first'],409);
  $q=$pdo->prepare('INSERT INTO channel_strategy_ideas(strategy_id,channel_id,title) VALUES(?,?,?)');$q->execute([$id,$channel,$title]);
  json_response(['idea_id'=>(int)$pdo->lastInsertId(),'status'=>'proposed'],201);
 }
 if($action==='idea_decision'){
  $id=filter_var($d['idea_id']??null,FILTER_VALIDATE_INT);$decision=(string)($d['decision']??'');
  if(!$id||!in_array($decision,['approved','rejected'],true)||$confirmation!=='REVIEW_CONTENT_IDEA')json_response(['error'=>'Invalid idea decision'],422);
  $q=$pdo->prepare("UPDATE channel_strategy_ideas SET status=? WHERE id=? AND status='proposed'");$q->execute([$decision,$id]);
  if($q->rowCount()!==1)json_response(['error'=>'Proposed idea not found'],409);
  json_response(['idea_id'=>$id,'status'=>$decision]);
 }
 if($action==='convert'){
  $id=filter_var($d['idea_id']??null,FILTER_VALIDATE_INT);
  if(!$id||$confirmation!=='CREATE_DRAFT_PROJECT')json_response(['error'=>'Explicit project creation confirmation required'],422);
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT i.channel_id,i.title FROM channel_strategy_ideas i JOIN channel_strategy_drafts s ON s.id=i.strategy_id AND s.status='approved' WHERE i.id=? AND i.status='approved' FOR UPDATE");$q->execute([$id]);$idea=$q->fetch();
  if(!$idea){$pdo->rollBack();json_response(['error'=>'Approved unconverted idea required'],409);}
  $q=$pdo->prepare("INSERT INTO projects(channel_id,title,status) VALUES(?,?,'draft')");$q->execute([$idea['channel_id'],$idea['title']]);$project=(int)$pdo->lastInsertId();
  $q=$pdo->prepare("UPDATE channel_strategy_ideas SET status='converted',project_id=? WHERE id=? AND status='approved'");$q->execute([$project,$id]);$pdo->commit();
  json_response(['idea_id'=>$id,'project_id'=>$project,'status'=>'draft','queued_tasks'=>0,'published'=>false],201);
 }
 json_response(['error'=>'Unsupported action'],422);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
