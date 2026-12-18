$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$php='E:\xampp\php\php.exe'
if(-not(Test-Path $php)){$php='C:\xampp\php\php.exe'}
if(-not(Test-Path $php)){throw 'XAMPP PHP not found. Edit $php.'}
& $php (Join-Path $root 'backend\php\cli\video_render_worker.php')
if($LASTEXITCODE -ne 0){throw "Video render worker failed: $LASTEXITCODE"}
