# Run manually in PowerShell after reviewing the task definition.
# This registers a Windows task, but does not execute it or enable publishing.
$ErrorActionPreference = 'Stop'
$runner=(Resolve-Path (Join-Path $PSScriptRoot 'run-content-scheduler.ps1')).Path
$taskName='NAYAK-AI-Social-Content-Queue'
$argument='-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "'+$runner+'"'
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argument
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(2) -RepetitionInterval (New-TimeSpan -Minutes 5)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 3)
Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings -Description 'Queue due NAYAK Planner tasks only. No AI execution or publishing.' -Force | Out-Null
Write-Host "Registered $taskName. Verify in Task Scheduler. Run manually to test."
