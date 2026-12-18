# Explicit opt-in: registers a task to run Planner/Script/SEO drafts in background.
$ErrorActionPreference='Stop'
$runner=(Resolve-Path (Join-Path $PSScriptRoot 'run-agent-worker.ps1')).Path
$taskName='NAYAK-AI-Social-Agent-Worker'
$argument='-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "'+$runner+'"'
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argument
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(2) -RepetitionInterval (New-TimeSpan -Minutes 5)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 9)
Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Settings $settings -Description 'Generate Planner/Script/SEO drafts only; all results await review; no publishing.' -Force | Out-Null
Write-Host "Registered $taskName. Review the task in Windows Task Scheduler."
