# Phase 50: Explicit opt-in draft pipeline E2E test with best-effort result recording.
param([int]$ProjectId=0,[switch]$Execute,[string]$BaseUrl='http://127.0.0.1/NAYAK_AI_Social')
$ErrorActionPreference='Stop'
if($BaseUrl -notmatch '^http://(127\.0\.0\.1|localhost)(:\d{1,5})?(/|$)'){throw 'BaseUrl must be localhost HTTP'}
if(-not $Execute -or $ProjectId -le 0){
 Write-Host 'DRY RUN: no API calls, tasks, or test history writes. Use -Execute -ProjectId <dedicated-test-project-id> after stopping other workers.'
 exit 0
}
$token=[Environment]::GetEnvironmentVariable('APP_WRITE_TOKEN','Process')
if([string]::IsNullOrWhiteSpace($token)-or $token.Length -lt 24){throw 'APP_WRITE_TOKEN must be configured in the current PowerShell process.'}
$base=$BaseUrl.TrimEnd('/')+'/backend/php/api/orchestrator'
$headers=@{'X-App-Token'=$token;'Content-Type'='application/json'}
$ids=@{planner_task_id=$null;script_task_id=$null;seo_task_id=$null}
$createdTask=$false
$results=@()
$failure=''
function Record-Result([string]$Status,[string]$Note){
 $payload=@{
  confirmation='RECORD_TEST_RESULT';result=$Status;project_id=$ProjectId
  planner_task_id=$ids.planner_task_id;script_task_id=$ids.script_task_id
  seo_task_id=$ids.seo_task_id;notes=$Note
 }|ConvertTo-Json -Compress
 try{
  $saved=Invoke-RestMethod -Method Post -Uri "$base/test_results.php" -Headers $headers -Body $payload -TimeoutSec 12
  if(-not $saved.recorded){throw 'Server did not confirm recording'}
  Write-Host "Recorded test history #$($saved.id): $Status"
 }catch{
  Write-Warning 'Test history could not be recorded. Check migration 021 and local API logs. Test execution result remains unchanged.'
 }
}
try{
 # Global queue: a bounded preflight is not a concurrency lock. Run only on an idle, isolated instance.
 $tasks=Invoke-RestMethod -Method Get -Uri "$base/index.php" -TimeoutSec 10
 if(@($tasks.tasks|Where-Object { $_.status -eq 'queued' -or $_.status -eq 'running' }).Count -gt 0){throw 'Recent queued/running tasks exist. Stop other consumers and inspect the full queue.'}
 $topic='Original educational smoke test: how rainbows form (human review required)'
 Write-Host 'Creating Planner task. Real API calls may consume provider quota.'
 $created=Invoke-RestMethod -Method Post -Uri "$base/index.php" -Headers $headers -Body (@{project_id=$ProjectId;topic=$topic;format='shorts'}|ConvertTo-Json -Compress) -TimeoutSec 15
 $expected=[int]$created.task_id
 if($expected -le 0){throw 'Planner creation did not return a valid task ID; inspect database before retry.'}
 $createdTask=$true
 $ids.planner_task_id=$expected
 foreach($agent in @('planner','script','seo')){
  $response=Invoke-RestMethod -Method Post -Uri "$base/run_once.php" -Headers $headers -Body '{}' -TimeoutSec 180
  if([int]$response.task_id -ne $expected -or $response.agent -ne $agent -or $response.status -ne 'awaiting_review'){
   throw "Unexpected $agent response. Expected task #$expected; inspect orchestrator before retry."
  }
  $ids[$agent+'_task_id']=$expected
  $results+= [pscustomobject]@{Agent=$agent;TaskId=$expected;Status=$response.status}
  if($agent -ne 'seo'){
   $nextAgent=if($agent -eq 'planner'){'script'}else{'seo'}
   $expected=[int]$response.next_task_id
   if($expected -le 0 -or $response.next_agent -ne $nextAgent){throw "Invalid $agent handoff"}
  }
 }
 $results|Format-Table -AutoSize
 Record-Result 'passed' 'All three agents returned awaiting_review; publishing not tested'
 Write-Host 'PASS: Draft pipeline completed; human review required. No upload.'
 exit 0
}catch{
 $failure=$_.Exception.Message
 Write-Warning $failure
 if($createdTask){
  $status=if($results.Count -eq 0){'incomplete'}else{'failed'}
  Record-Result $status ('Pipeline interrupted after '+$results.Count+' verified steps; inspect local logs')
 }else{
  Write-Warning 'No confirmed test task created; no history record written.'
 }
 Write-Error 'Pipeline test did not pass. Inspect tasks and logs before any retry.' -ErrorAction Continue
 exit 1
}
