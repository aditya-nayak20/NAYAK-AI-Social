# Phase 67 — read-only integrated audit runner. Does not install, migrate, enqueue or upload.
param(
 [string]$BaseUrl = 'http://127.0.0.1/NAYAK_AI_Social',
 [string]$OutputPath = ''
)
$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
if($BaseUrl -notmatch '^http://(127\.0\.0\.1|localhost)(:\d{1,5})?(/|$)'){throw 'BaseUrl must be localhost HTTP'}
if($OutputPath -eq ''){$OutputPath=Join-Path $root 'audit-results.json'}
$results=New-Object System.Collections.Generic.List[object]
function Add-Result([string]$Name,[bool]$Passed,[string]$Detail){
 $results.Add([pscustomobject]@{name=$Name;passed=$Passed;detail=$Detail})
 Write-Host ('['+$(if($Passed){'PASS'}else{'FAIL'})+'] '+$Name+' — '+$Detail)
}
function Test-Get([string]$Name,[string]$Url,[scriptblock]$Validate){
 try{
  $data=Invoke-RestMethod -Method GET -Uri $Url -TimeoutSec 10 -ErrorAction Stop
  Add-Result $Name ([bool](& $Validate $data)) 'Local GET response inspected'
 }catch{Add-Result $Name $false $_.Exception.Message}
}
$base=$BaseUrl.TrimEnd('/')
$static=Join-Path $PSScriptRoot 'audit-code.ps1'
try{
 & powershell.exe -NoProfile -ExecutionPolicy Bypass -File $static -Root $root
 Add-Result 'PHP Python JS static audit' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
}catch{Add-Result 'PHP Python JS static audit' $false $_.Exception.Message}
try{
 $python=Get-Command python -ErrorAction SilentlyContinue
 if(-not $python){Add-Result 'Frontend PHP API contracts' $false 'Python not on PATH'}
 else {
  & python (Join-Path $root 'scripts/tests/check_api_contracts.py')
  Add-Result 'Frontend PHP API contracts' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
 }
}catch{Add-Result 'Frontend PHP API contracts' $false $_.Exception.Message}
try{
 $phpExe=Get-Command php.exe -ErrorAction SilentlyContinue
 if(-not $phpExe){
  foreach($candidate in @('E:\\xampp\\php\\php.exe','C:\\xampp\\php\\php.exe')){
   if(Test-Path $candidate){$phpExe=[pscustomobject]@{Source=$candidate};break}
  }
 }
 if(-not $phpExe){Add-Result 'MySQL schema integration' $false 'PHP executable not found'}
 else{
  $schemaOutput=& $phpExe.Source (Join-Path $root 'backend/php/cli/check_mysql_schema.php') 2>&1
  $schemaExit=$LASTEXITCODE
  if($schemaExit -eq 0){Add-Result 'MySQL schema integration' $true 'Expected tables found (read-only)'}
  else{Add-Result 'MySQL schema integration' $false ('Exit '+$schemaExit+'; '+(($schemaOutput|Out-String).Trim()))}
 }
}catch{Add-Result 'MySQL schema integration' $false $_.Exception.Message}
try{
 $py=Get-Command python -ErrorAction SilentlyContinue
 if(-not $py){Add-Result 'PHP FastAPI bridge contract' $false 'Python not on PATH'}
 else{
  & python (Join-Path $root 'scripts/tests/check_php_fastapi_bridge.py')
  Add-Result 'PHP FastAPI bridge contract' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
 }
}catch{Add-Result 'PHP FastAPI bridge contract' $false $_.Exception.Message}
try{
 $py=Get-Command python -ErrorAction SilentlyContinue
 if(-not $py){Add-Result 'Media agent safe preflight' $false 'Python not on PATH'}
 else{
  & python (Join-Path $root 'scripts/tests/test_media_agents.py')
  Add-Result 'Media agent safe preflight' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
 }
}catch{Add-Result 'Media agent safe preflight' $false $_.Exception.Message}
try{
 $phpExe=Get-Command php.exe -ErrorAction SilentlyContinue
 if(-not $phpExe){
  foreach($candidate in @('E:\\xampp\\php\\php.exe','C:\\xampp\\php\\php.exe')){
   if(Test-Path $candidate){$phpExe=[pscustomobject]@{Source=$candidate};break}
  }
 }
 if(-not $phpExe){Add-Result 'Multi-channel queue audit' $false 'PHP executable not found'}
 else{
  $channelOutput=& $phpExe.Source (Join-Path $root 'backend/php/cli/check_multi_channel.php') 2>&1
  $channelExit=$LASTEXITCODE
  if($channelExit -eq 0){Add-Result 'Multi-channel queue audit' $true 'Channel profiles and queue snapshot inspected'}
  else{Add-Result 'Multi-channel queue audit' $false ('Exit '+$channelExit+'; '+(($channelOutput|Out-String).Trim()))}
 }
}catch{Add-Result 'Multi-channel queue audit' $false $_.Exception.Message}
try{
 $py=Get-Command python -ErrorAction SilentlyContinue
 if(-not $py){Add-Result 'Channel queue isolation regression' $false 'Python not on PATH'}
 else{
  & python (Join-Path $root 'scripts/tests/check_channel_queue_isolation.py')
  Add-Result 'Channel queue isolation regression' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
 }
}catch{Add-Result 'Channel queue isolation regression' $false $_.Exception.Message}
try{
 $phpExe=Get-Command php.exe -ErrorAction SilentlyContinue
 if(-not $phpExe){
  foreach($candidate in @('E:\\xampp\\php\\php.exe','C:\\xampp\\php\\php.exe')){
   if(Test-Path $candidate){$phpExe=[pscustomobject]@{Source=$candidate};break}
  }
 }
 if(-not $phpExe){Add-Result 'Worker concurrency diagnostics' $false 'PHP executable not found'}
 else{
  $workerOutput=& $phpExe.Source (Join-Path $root 'backend/php/cli/check_worker_concurrency.php') 2>&1
  $workerExit=$LASTEXITCODE
  if($workerExit -eq 0){Add-Result 'Worker concurrency diagnostics' $true 'No duplicate completion events detected'}
  else{Add-Result 'Worker concurrency diagnostics' $false ('Exit '+$workerExit+'; '+(($workerOutput|Out-String).Trim()))}
 }
}catch{Add-Result 'Worker concurrency diagnostics' $false $_.Exception.Message}
try{
 $py=Get-Command python -ErrorAction SilentlyContinue
 if(-not $py){Add-Result 'Phase 80-97 structural inventory' $false 'Python not on PATH'}
 else{
  & python (Join-Path $root 'scripts/tests/audit_phase80_97.py')
  Add-Result 'Phase 80-97 structural inventory' ($LASTEXITCODE -eq 0) ('Exit code '+$LASTEXITCODE)
 }
}catch{Add-Result 'Phase 80-97 structural inventory' $false $_.Exception.Message}
Test-Get 'FastAPI health' 'http://127.0.0.1:8018/health' {param($x) $x.status -eq 'ok' -and $x.publishing_enabled -eq $false}
Test-Get 'PHP diagnostics' "$base/backend/php/api/orchestrator/system_diagnostics.php" {param($x) $null -ne $x.checks -and $x.read_only -eq $true}
Test-Get 'Worker health' "$base/backend/php/api/orchestrator/worker_health.php" {param($x) $null -ne $x.workers -and $x.read_only -eq $true}
Test-Get 'Pipeline monitor' "$base/backend/php/api/orchestrator/pipeline_monitor.php" {param($x) $null -ne $x.channels -and $x.read_only -eq $true}
Test-Get 'Recovery overview' "$base/backend/php/api/orchestrator/pipeline_recovery.php" {param($x) $null -ne $x.summary -and $x.automatic_recovery -eq $false}
$failed=@($results|Where-Object {-not $_.passed}).Count
$report=[ordered]@{generated_at=(Get-Date).ToString('o');scope='read_only_static_and_local_get';passed=($results.Count-$failed);failed=$failed;checks=@($results)}
$report|ConvertTo-Json -Depth 6|Set-Content -LiteralPath $OutputPath -Encoding UTF8
Write-Host "Audit report: $OutputPath"
Write-Host "Passed: $($results.Count-$failed) / $($results.Count)"
if($failed){exit 1};exit 0
