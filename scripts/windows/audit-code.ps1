param([string]$Root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path)
$ErrorActionPreference = 'Stop'
$failures = 0
function Report($label,$ok,$detail) {
 if ($ok) { Write-Host "[PASS] $label $detail" -ForegroundColor Green }
 else { Write-Host "[FAIL] $label $detail" -ForegroundColor Red; $script:failures++ }
}
Write-Host "NAYAK AI Social — static code audit (does not modify DB or publish)"
$php = 'php'; $python = 'python'; $node = 'node'
foreach ($exe in @($php,$python,$node)) {
 $found = [bool](Get-Command $exe -ErrorAction SilentlyContinue)
 Report "Tool $exe" $found ''
}
if (Get-Command php -ErrorAction SilentlyContinue) {
 $files = @(Get-ChildItem (Join-Path $Root 'backend\php') -Recurse -File -Filter '*.php')
 foreach ($file in $files) {
  $out = & php -l $file.FullName 2>&1
  Report "PHP $($file.FullName.Substring($Root.Length + 1))" ($LASTEXITCODE -eq 0) ($out -join ' ')
 }
}
if (Get-Command python -ErrorAction SilentlyContinue) {
 $files = @(Get-ChildItem (Join-Path $Root 'ai_engine') -Recurse -File -Filter '*.py' | Where-Object { $_.FullName -notmatch '[\\/](venv|\.venv|__pycache__)[\\/]' })
 foreach ($file in $files) {
  $source = [IO.File]::ReadAllText($file.FullName)
  $check = $source | & python -c 'import ast,sys; ast.parse(sys.stdin.read())' 2>&1
  Report "Python $($file.FullName.Substring($Root.Length + 1))" ($LASTEXITCODE -eq 0) ($check -join ' ')
 }
}
if (Get-Command node -ErrorAction SilentlyContinue) {
 $files = @(Get-ChildItem (Join-Path $Root 'frontend') -Recurse -File -Filter '*.js')
 foreach ($file in $files) {
  $out = & node --check $file.FullName 2>&1
  Report "JS $($file.FullName.Substring($Root.Length + 1))" ($LASTEXITCODE -eq 0) ($out -join ' ')
 }
}
$sqlFiles = @(Get-ChildItem (Join-Path $Root 'database\migrations') -File -Filter '*.sql')
Report 'SQL migration files found' ($sqlFiles.Count -gt 0) "count=$($sqlFiles.Count); execution not tested"
Write-Host "Static audit failures: $failures"
if ($failures -gt 0) { exit 1 } else { exit 0 }
