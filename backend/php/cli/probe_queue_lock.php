<?php
declare(strict_types=1);
/**
 * Phase 84: safe lock-contention probe. NEVER creates tasks or writes.
 * Locks only the existing dispatch cursor row, then rolls back.
 */
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
require_once __DIR__.'/../config/database.php';
$hold=filter_var($argv[1]??null,FILTER_VALIDATE_INT);
if($hold===false||$hold<0||$hold>1500){fwrite(STDERR,"hold_ms must be 0..1500\n");exit(2);}
$pdo=null;
try{
 $pdo=db();
 $pdo->exec("SET SESSION innodb_lock_wait_timeout=5");
 $started=microtime(true);
 $pdo->beginTransaction();
 $q=$pdo->query('SELECT last_channel_id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE');
 $cursor=$q->fetchColumn();
 if($cursor===false)throw new RuntimeException('Migration 023 missing');
 $waitMs=round((microtime(true)-$started)*1000,2);
 usleep($hold*1000);
 $pdo->rollBack();
 echo json_encode(['status'=>'ok','lock_wait_ms'=>$waitMs,'held_ms'=>$hold,'cursor'=>(int)$cursor,'rolled_back'=>true],JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){
 if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
 $code=($e instanceof PDOException)?(string)$e->getCode():'unknown';
 fwrite(STDERR,json_encode(['status'=>'error','sqlstate'=>$code,'message'=>'Lock probe failed; inspect local database and migration'])."\n");
 exit(1);
}
