# Opt-in scheduled worker: one scene per 15 minutes, no publication.
$ErrorActionPreference='Stop'
$runner=(Resolve-Path (Join-Path $PSScriptRoot 'run-scene-image-worker.ps1')).Path
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "'+$runner+'"')
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(2) -RepetitionInterval (New-TimeSpan -Minutes 15)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 12)
Register-ScheduledTask -TaskName 'NAYAK-AI-Social-Scene-Image-Worker' -Action $action -Trigger $trigger -Settings $settings -Description 'Generate one explicitly queued approved scene image per run. Human review required.' -Force | Out-Null
Write-Host 'Scene image worker installed; inspect Windows Task Scheduler.'
