# Runs one local CLI scheduler pass. No web API or uploads.
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path $php)) {
  $php = 'E:\xampp\php\php.exe'
}
if (-not (Test-Path $php)) {
  throw 'PHP not found. Edit $php to your XAMPP php.exe path.'
}
$worker = Join-Path $root 'backend\php\cli\schedule_worker.php'
if (-not (Test-Path $worker)) { throw 'Scheduler worker missing.' }
& $php $worker
if ($LASTEXITCODE -ne 0) { throw "Scheduler worker exited with code $LASTEXITCODE" }
