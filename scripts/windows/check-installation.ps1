# Phase 46 - read-only local installation verification.
# Run from PowerShell: powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\check-installation.ps1
$ErrorActionPreference = 'Continue'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$results = New-Object System.Collections.Generic.List[object]
function Add-Check([string]$Name,[bool]$Passed,[string]$Advice) {
 $results.Add([pscustomobject]@{ Component=$Name; Status=$(if($Passed){'OK'}else{'CHECK'}); Advice=$Advice })
}
$php = Get-Command php.exe -ErrorAction SilentlyContinue
if (-not $php) {
 foreach($p in @('E:\xampp\php\php.exe','C:\xampp\php\php.exe')) {if(Test-Path $p){$php=[pscustomobject]@{Source=$p};break}}
}
Add-Check 'PHP executable' ($null -ne $php) 'Install/start XAMPP; add its php folder to PATH or use the full php.exe path.'
if($php){$version = & $php.Source -r 'echo PHP_VERSION;' 2>$null;Add-Check 'PHP 8.1+' ($LASTEXITCODE -eq 0 -and [version]$version -ge [version]'8.1') 'Use PHP 8.1 or newer.'}
$python=Get-Command python.exe -ErrorAction SilentlyContinue
Add-Check 'Python executable' ($null -ne $python) 'Install Python 3.10+ and add it to PATH.'
if($python){
 $v=& $python.Source -c 'import sys; print(".".join(map(str,sys.version_info[:3])))' 2>$null
 Add-Check 'Python 3.10+' ($LASTEXITCODE -eq 0 -and [version]$v -ge [version]'3.10') 'Use Python 3.10 or newer.'
 $deps=& $python.Source -c 'import fastapi,uvicorn,pydantic; print("ok")' 2>$null
 Add-Check 'FastAPI dependencies' ($LASTEXITCODE -eq 0) 'Install project Python requirements in the intended virtual environment.'
}
$ffmpeg=Get-Command ffmpeg.exe -ErrorAction SilentlyContinue
Add-Check 'FFmpeg executable' ($null -ne $ffmpeg) 'Install FFmpeg and add its bin directory to PATH.'
Add-Check 'Project config/.env' (Test-Path (Join-Path $root 'config\.env')) 'Copy config/.env.example to config/.env and configure credentials privately.'
Add-Check 'Project ai_engine/main.py' (Test-Path (Join-Path $root 'ai_engine\main.py')) 'Verify git pull and project directory.'
foreach($name in @('NAYAK-AI-Social-Agent-Worker','NAYAK-AI-Social-Content-Scheduler')){
 $task=Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
 Add-Check ('Optional task: '+$name) ($null -ne $task) 'Optional: install only after reviewing its PowerShell installer. No task is installed by this checker.'
}
try{
 $r=Invoke-RestMethod -Uri 'http://127.0.0.1:8018/health' -TimeoutSec 3 -ErrorAction Stop
 Add-Check 'FastAPI health' ($r.status -eq 'ok') 'Start local FastAPI on port 8018.'
}catch{Add-Check 'FastAPI health' $false 'Start local FastAPI on port 8018; verify its console logs.'}
$results | Format-Table -AutoSize -Wrap
Write-Host 'Read-only verification finished. No installs, migrations, or scheduled-task changes were made.'
