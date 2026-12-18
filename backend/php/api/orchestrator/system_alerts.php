<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/system_alert_evaluator.php';
require_method('GET');require_local_request();
try{
 $alerts=evaluate_system_alerts(db());
 json_response(['alerts'=>$alerts,'total'=>count($alerts),'read_only'=>true,'automatic_actions'=>false,'note'=>'Heuristic alerts from DB snapshots. Missing optional workers are informational, not proof of outage. No push notifications.']);
}catch(Throwable $e){server_error($e);}
