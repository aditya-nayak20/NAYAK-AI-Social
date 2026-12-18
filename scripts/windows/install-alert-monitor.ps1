# Explicit opt-in. Creates only a monitoring task, not agent execution.
$ErrorActionPreference='Stop'
$runner=(Resolve-Path (Join-Path $PSScriptRoot 'run-alert-monitor.ps1')).Path
$name='NAYAK-AI-Social-Alert-Monitor'
if(Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue){throw 'Task already exists. Inspect it before making changes.'}
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "'+$runner+'"')
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(2) -RepetitionInterval (New-TimeSpan -Minutes 15)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 3)
Register-ScheduledTask -TaskName $name -Action $action -Trigger $trigger -Settings $settings -Description 'Local alert snapshots only; no AI or publishing' | Out-Null
Write-Host "Registered $name. Check Windows Task Scheduler and disable it if monitoring is not wanted."
