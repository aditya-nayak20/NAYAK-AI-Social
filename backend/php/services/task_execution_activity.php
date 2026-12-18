<?php
declare(strict_types=1);
/** Phase 91: a fenced activity checkpoint, never a lease renewal. */
function record_task_execution_activity(PDO $pdo,int $taskId,string $token,string $stage): bool {
 if(!in_array($stage,['claimed','preparing','provider_call','provider_returned','saving'],true))throw new InvalidArgumentException('Invalid execution stage');
 $q=$pdo->prepare("UPDATE orchestrator_tasks SET execution_activity_at=UTC_TIMESTAMP(),execution_stage=? WHERE id=? AND status='running' AND execution_token=?");
 $q->execute([$stage,$taskId,$token]);
 return $q->rowCount()===1;
}
