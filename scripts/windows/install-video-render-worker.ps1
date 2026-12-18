# Explicit opt-in: render one approved media job per 20-minute pass.
$ErrorActionPreference='Stop'
$runner=(Resolve-Path (Join-Path $PSScriptRoot 'run-video-render-worker.ps1')).Path
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "'+$runner+'"')
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(2) -RepetitionInterval (New-TimeSpan -Minutes 20)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 18)
Register-ScheduledTask -TaskName 'NAYAK-AI-Social-Video-Render-Worker' -Action $action -Trigger $trigger -Settings $settings -Description 'Render one explicitly approved media job. No uploads or publishing.' -Force | Out-Null
Write-Host 'Video render worker installed. Inspect Task Scheduler.'
