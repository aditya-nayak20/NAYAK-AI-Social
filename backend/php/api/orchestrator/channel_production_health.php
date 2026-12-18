<?php
declare(strict_types=1);
/** Phase 95: read-only channel production health, computed from task snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_production_health.php';
require_once __DIR__.'/../../services/channel_health_recommendations.php';
require_once __DIR__.'/../../services/channel_health_snapshot.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
try{
 $pdo=db();
 $out=calculate_channel_health_snapshot($pdo,$days);
 json_response(['days'=>$days,'channels'=>$out,'read_only'=>true,'automatic_actions'=>false,'recommendations_read_only'=>true,'publishing_enabled'=>false,'score_definition'=>'Heuristic 0-100 for observed draft execution reliability; no_data for zero tasks. Not a content quality, monetization or YouTube policy score.']);
}catch(Throwable $e){server_error($e);}
