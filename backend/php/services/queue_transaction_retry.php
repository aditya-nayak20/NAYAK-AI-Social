<?php
declare(strict_types=1);
/**
 * Phase 85. Retry only a FULL database-only transaction callback that is
 * idempotent and has no external side effects. Never wrap AI calls, HTTP,
 * file writes, uploads, or an already-open transaction.
 */
function queue_is_transient_lock_error(Throwable $e): bool {
 if(!($e instanceof PDOException))return false;
 $info=$e->errorInfo??[];
 $driver=isset($info[1])?(int)$info[1]:0;
 $state=(string)($info[0]??$e->getCode());
 return in_array($driver,[1205,1213],true)||in_array($state,['40001','41000'],true);
}
function queue_transaction_retry(PDO $pdo, callable $work, int $maxAttempts=3): array {
 if($maxAttempts<1||$maxAttempts>3)throw new InvalidArgumentException('Attempts must be 1..3');
 if($pdo->inTransaction())throw new LogicException('Retry wrapper requires no active transaction');
 for($attempt=1;$attempt<=$maxAttempts;$attempt++){
  try{
   $pdo->beginTransaction();
   $value=$work($pdo);
   $pdo->commit();
   return ['value'=>$value,'attempts'=>$attempt];
  }catch(Throwable $e){
   if($pdo->inTransaction())$pdo->rollBack();
   if(!queue_is_transient_lock_error($e)||$attempt===$maxAttempts)throw $e;
   // Small bounded jitter reduces repeated collision. Only after rollback.
   usleep(($attempt*75+random_int(0,50))*1000);
  }
 }
 throw new LogicException('Unreachable');
}
