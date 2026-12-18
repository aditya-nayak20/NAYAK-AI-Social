# Execute one bounded local Planner/Script/SEO worker pass.
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path $php)) { $php = 'E:\xampp\php\php.exe' }
if (-not (Test-Path $php)) { throw 'PHP not found. Edit $php to your XAMPP php.exe path.' }
$worker = Join-Path $root 'backend\php\cli\agent_worker.php'
if (-not (Test-Path $worker)) { throw 'Agent worker missing.' }
& $php $worker
if ($LASTEXITCODE -ne 0) { throw "Agent worker failed with exit code $LASTEXITCODE" }
