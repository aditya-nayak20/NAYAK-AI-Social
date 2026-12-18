<?php
declare(strict_types=1);
/** Phase 111/112: read-only sampled audit health, shared with manual snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/production_audit_health_snapshot.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>500)json_response(['error'=>'limit must be 1-500 per stage'],422);
try{json_response(calculate_production_audit_health(db(),(int)$limit));}
catch(Throwable $e){server_error($e);}
