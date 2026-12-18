# Phase 47: localhost-only read-only smoke tests.
param([string]$BaseUrl='http://127.0.0.1/NAYAK_AI_Social')
$ErrorActionPreference='Stop'
if($BaseUrl -notmatch '^http://(127\.0\.0\.1|localhost)(:\d{1,5})?(/|$)'){throw 'BaseUrl must be localhost HTTP'}
$base=$BaseUrl.TrimEnd('/')
$tests=New-Object System.Collections.Generic.List[object]
function Check-Endpoint([string]$Name,[string]$Url,[scriptblock]$Validate){
 try{
  $result=Invoke-RestMethod -Method Get -Uri $Url -TimeoutSec 8 -ErrorAction Stop
  if(-not (& $Validate $result)){throw 'Unexpected response shape'}
  $tests.Add([pscustomobject]@{Test=$Name;Result='PASS';Detail='Valid read-only response'})
 }catch{
  $tests.Add([pscustomobject]@{Test=$Name;Result='FAIL';Detail=$_.Exception.Message})
 }
}
Check-Endpoint 'FastAPI health' 'http://127.0.0.1:8018/health' {param($x) $x.status -eq 'ok' -and $x.publishing_enabled -eq $false}
Check-Endpoint 'PHP setup check' "$base/backend/php/api/orchestrator/setup_check.php" {param($x) $null -ne $x.items -and $x.read_only -eq $true}
Check-Endpoint 'PHP diagnostics' "$base/backend/php/api/orchestrator/system_diagnostics.php" {param($x) $null -ne $x.checks -and $x.read_only -eq $true}
Check-Endpoint 'Worker health' "$base/backend/php/api/orchestrator/worker_health.php" {param($x) $null -ne $x.workers -and $x.read_only -eq $true}
Check-Endpoint 'Pipeline monitor' "$base/backend/php/api/orchestrator/pipeline_monitor.php" {param($x) $null -ne $x.channels -and $x.read_only -eq $true}
Check-Endpoint 'Recovery overview' "$base/backend/php/api/orchestrator/pipeline_recovery.php" {param($x) $null -ne $x.summary -and $x.automatic_recovery -eq $false}
$tests | Format-Table -AutoSize -Wrap
$pass=@($tests|Where-Object Result -eq 'PASS').Count
Write-Host "Smoke test result: $pass/$($tests.Count) passed. No POST requests made."
if($pass -ne $tests.Count){exit 1}
exit 0
