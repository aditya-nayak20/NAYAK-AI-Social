<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $q=$pdo->query("SELECT id,project_id,result,planner_task_id,script_task_id,seo_task_id,notes,created_at FROM pipeline_test_runs WHERE result IN ('failed','incomplete') ORDER BY id DESC LIMIT 50");
 $runs=$q->fetchAll();$out=[];
 $task=$pdo->prepare('SELECT id,agent,status,attempts,max_attempts,updated_at FROM orchestrator_tasks WHERE id=?');
 foreach($runs as $run){
  $stages=[];$category='unverified';$advice='Inspect PHP and FastAPI logs and verify the original test output before retrying.';
  foreach(['planner','script','seo'] as $agent){
   $id=$run[$agent.'_task_id'];
   if($id===null){$stages[]=['agent'=>$agent,'task_id'=>null,'status'=>'not_recorded'];continue;}
   $task->execute([(int)$id]);$row=$task->fetch();
   if(!$row){$stages[]=['agent'=>$agent,'task_id'=>(int)$id,'status'=>'not_found'];$category='missing_task';$advice='Recorded task was not found. Verify database and project IDs; do not create duplicates blindly.';continue;}
   $status=(string)$row['status'];
   $stages[]=['agent'=>$agent,'task_id'=>(int)$id,'status'=>$status,'attempts'=>(int)$row['attempts'],'updated_at'=>$row['updated_at']];
   if($status==='failed'){$category='agent_task_failed';$advice='Inspect local orchestrator/Python provider logs and task recovery view; retry only after investigating.';}
   elseif($status==='running'&&$category!=='agent_task_failed'){$category='possibly_interrupted';$advice='A task remains running. Verify worker state and logs; do not automatically reset or retry.';}
  }
  if($category==='unverified'&&$run['result']==='incomplete'){$category='early_interruption';$advice='Test ended before a verified stage; inspect queue, credentials, services and the original console output.';}
  $out[]=['test_id'=>(int)$run['id'],'project_id'=>$run['project_id']===null?null:(int)$run['project_id'],'reported_result'=>$run['result'],'created_at'=>$run['created_at'],'category'=>$category,'suggestion'=>$advice,'stages'=>$stages];
 }
 json_response(['analyses'=>$out,'read_only'=>true,'automatic_retry'=>false,'note'=>'Heuristic diagnostics from recorded task states; not verified root causes. No logs or secrets returned.']);
}catch(Throwable $e){server_error($e);}
