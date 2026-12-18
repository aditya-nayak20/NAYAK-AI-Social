<?php
declare(strict_types=1);
require_once __DIR__.'/../../backend/php/lib/audit_action_csv.php';
function check(bool $pass,string $label): void {if(!$pass){fwrite(STDERR,"[FAIL] ".$label.PHP_EOL);exit(1);}}
foreach(['=1+1','+1','-1','@SUM(A1)','  =1','＝1',"\tHello","\n=1","\u{FEFF}=1"] as $value)check(audit_csv_cell($value)==="'".$value,'formula/control neutralization');
check(audit_csv_cell('Normal, "quoted"')==='Normal, "quoted"','ordinary text');
check(audit_csv_cell(null)===''&&audit_csv_cell(false)==='0'&&audit_csv_cell(0)==='0','null and boolean');
check(audit_csv_id('1234567890123456')==="'1234567890123456",'large ID protected');
$stream=fopen('php://temp','w+');audit_csv_write($stream,['a,b','"quoted"',"line\nbreak",'=1+1']);rewind($stream);
check(fgetcsv($stream,0,',','"','')===['a,b','"quoted"',"line\nbreak","'=1+1"],'CSV roundtrip');
fclose($stream);echo "[PASS] CSV safeguards and quoting".PHP_EOL;
