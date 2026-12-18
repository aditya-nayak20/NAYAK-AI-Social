# Phase 55 - one bounded, read/write-alert-history-only pass.
$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$php=$null
foreach($candidate in @('E:\xampp\php\php.exe','C:\xampp\php\php.exe')){
 if(Test-Path $candidate){$php=$candidate;break}
}
if(-not $php){throw 'XAMPP php.exe not found; edit this script to configure its location.'}
$worker=Join-Path $root 'backend\php\cli\alert_monitor_worker.php'
if(-not (Test-Path $worker)){throw 'Alert monitor PHP worker not found.'}
& $php $worker
if($LASTEXITCODE -ne 0){throw "Alert monitor failed with exit code $LASTEXITCODE"}
