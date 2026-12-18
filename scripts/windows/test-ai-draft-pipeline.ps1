# Phase 48. Explicit opt-in real draft pipeline test. This creates database tasks and calls OpenRouter.
param([int]$ProjectId=0,[switch]$Execute,[string]$BaseUrl='http://127.0.0.1/NAYAK_AI_Social')
$ErrorActionPreference='Stop'
if($BaseUrl -notmatch '^http://(127\.0\.0\.1|localhost)(:\d{1,5})?(/|$)'){throw 'BaseUrl must be localhost HTTP'}
if(-not $Execute -or $ProjectId -le 0){
 Write-Host 'DRY RUN. No tasks created. To execute: set APP_WRITE_TOKEN in this PowerShell session; stop background Agent Worker; run with -Execute -ProjectId <dedicated-test-project-id>.'
 exit 0
}
$token=[Environment]::GetEnvironmentVariable('APP_WRITE_TOKEN','Process')
if([string]::IsNullOrWhiteSpace($token)-or $token.Length -lt 24){throw 'Set APP_WRITE_TOKEN in the current PowerShell process (never pass it as a CLI argument).'}
$base=$BaseUrl.TrimEnd('/')+'/backend/php/api/orchestrator'
$headers=@{'X-App-Token'=$token;'Content-Type'='application/json'}
$tasks=Invoke-RestMethod -Method Get -Uri "$base/index.php" -TimeoutSec 10
if(@($tasks.tasks|Where-Object { $_.status -eq 'queued' -or $_.status -eq 'running' }).Count -gt 0){throw 'Queued or running tasks detected in recent task list. Stop workers and clear queue before test.'}
$topic='Original educational smoke test: how rainbows form (human review required)'
Write-Host 'Creating one Planner task. This is a real DB write and may use paid/free OpenRouter quota.'
$created=Invoke-RestMethod -Method Post -Uri "$base/index.php" -Headers $headers -Body (@{project_id=$ProjectId;topic=$topic;format='shorts'}|ConvertTo-Json -Compress) -TimeoutSec 15
$expected=[int]$created.task_id
if($expected -le 0){throw 'Planner creation returned no task ID'}
$results=@()
foreach($agent in @('planner','script','seo')){
 $result=Invoke-RestMethod -Method Post -Uri "$base/run_once.php" -Headers $headers -Body '{}' -TimeoutSec 180
 if([int]$result.task_id -ne $expected -or $result.agent -ne $agent -or $result.status -ne 'awaiting_review'){
  throw "Unexpected pipeline result at $agent. Expected task $expected. Inspect Orchestrator manually; do not retry blindly."
 }
 $results+= [pscustomobject]@{Agent=$agent;TaskId=$expected;Status=$result.status;QualityScore=$(if($null -ne $result.quality){$result.quality.score}else{'N/A'})}
 if($agent -ne 'seo'){
  $expected=[int]$result.next_task_id
  if($expected -le 0 -or $result.next_agent -ne $(if($agent -eq 'planner'){'script'}else{'seo'})){throw 'Invalid agent handoff'}
 }
}
$results|Format-Table -AutoSize
Write-Host 'PASS: Planner -> Script -> SEO produced drafts awaiting human review. No upload performed.'
