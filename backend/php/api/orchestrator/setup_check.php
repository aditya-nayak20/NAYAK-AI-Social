<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$items=[];
function setup_item(array &$items,string $name,bool $ok,string $next): void{
 $items[]=['name'=>$name,'status'=>$ok?'ok':'check','next_step'=>$next];
}
$root=dirname(__DIR__,4);
setup_item($items,'Project environment file',is_file($root.'/config/.env'),'Copy config/.env.example to config/.env and fill local settings; never commit secrets.');
setup_item($items,'PHP version',PHP_VERSION_ID>=80100,'Use PHP 8.1 or newer.');
setup_item($items,'PHP cURL',extension_loaded('curl'),'Enable curl in XAMPP php.ini.');
setup_item($items,'PHP PDO MySQL',extension_loaded('pdo_mysql'),'Enable pdo_mysql in XAMPP php.ini.');
setup_item($items,'APP_WRITE_TOKEN',strlen(app_config('APP_WRITE_TOKEN'))>=24,'Set a random APP_WRITE_TOKEN of at least 24 characters.');
try{
 $pdo=db();$pdo->query('SELECT 1');
 setup_item($items,'MySQL connection',true,'Database connection is working.');
 $required=['production_worker_heartbeats','channel_strategy_drafts','channel_strategy_pipeline_runs','orchestrator_quality_reviews'];
 $q=$pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?");
 foreach($required as $table){
  $q->execute([$table]);
  setup_item($items,'Database table '.$table,(int)$q->fetchColumn()===1,'Import the relevant existing migration in numeric order; back up the database first.');
 }
}catch(Throwable $e){
 error_log('[NAYAK setup check] '.$e->getMessage());
 setup_item($items,'MySQL connection',false,'Start XAMPP MySQL and check DB_HOST/DB_NAME/DB_USER settings.');
}
setup_item($items,'FastAPI project file',is_file($root.'/ai_engine/main.py'),'Verify the ai_engine directory is present.');
setup_item($items,'Windows checker script',is_file($root.'/scripts/windows/check-installation.ps1'),'Run git pull to obtain Phase 46 checker.');
json_response(['items'=>$items,'read_only'=>true,'note'=>'This PHP endpoint cannot reliably inspect Windows PATH, Python packages or Task Scheduler. Run the PowerShell checker on your PC. No secrets returned.']);
