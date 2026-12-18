$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$php='E:\xampp\php\php.exe'
if(-not(Test-Path $php)){$php='C:\xampp\php\php.exe'}
if(-not(Test-Path $php)){throw 'XAMPP PHP not found; edit $php path.'}
& $php (Join-Path $root 'backend\php\cli\scene_image_worker.php')
if($LASTEXITCODE -ne 0){throw "Scene worker failed with code $LASTEXITCODE"}
