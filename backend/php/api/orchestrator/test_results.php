<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_local_request();
try {
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $rows=$pdo->query('SELECT id,project_id,test_name,result,planner_task_id,script_task_id,seo_task_id,notes,created_at FROM pipeline_test_runs ORDER BY id DESC LIMIT 100')->fetchAll();
  $summary=$pdo->query("SELECT result,COUNT(*) AS total FROM pipeline_test_runs GROUP BY result")->fetchAll();
  json_response(['runs'=>$rows,'summary'=>$summary,'read_only'=>true,'note'=>'Reported test results, not independent verification.']);
 }
 require_method('POST');require_write_token();
 $data=request_json();
 if(($data['confirmation']??'')!=='RECORD_TEST_RESULT')json_response(['error'=>'Explicit recording confirmation required'],422);
 $result=(string)($data['result']??'');
 if(!in_array($result,['passed','failed','incomplete'],true))json_response(['error'=>'Invalid result'],422);
 $notes=trim((string)($data['notes']??''));
 if(mb_strlen($notes)>500)json_response(['error'=>'Notes too long'],422);
 $ids=[];
 foreach(['project_id','planner_task_id','script_task_id','seo_task_id'] as $key){
  $value=$data[$key]??null;
  if($value===null||$value===''){$ids[$key]=null;continue;}
  $valid=filter_var($value,FILTER_VALIDATE_INT);
  if(!$valid||$valid<1)json_response(['error'=>'Invalid '.$key],422);
  $ids[$key]=(int)$valid;
 }
 $q=$pdo->prepare("INSERT INTO pipeline_test_runs(project_id,test_name,result,planner_task_id,script_task_id,seo_task_id,notes) VALUES(?,'draft_pipeline_e2e',?,?,?,?,?)");
 $q->execute([$ids['project_id'],$result,$ids['planner_task_id'],$ids['script_task_id'],$ids['seo_task_id'],$notes]);
 json_response(['id'=>(int)$pdo->lastInsertId(),'result'=>$result,'recorded'=>true],201);
}catch(Throwable $e){server_error($e);}
