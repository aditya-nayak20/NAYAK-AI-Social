$ErrorActionPreference = 'Stop'
Write-Host 'NAYAK AI Social 26.12.18 — setup'
$root = Split-Path -Parent $PSScriptRoot
if (!(Test-Path (Join-Path $root 'config\.env'))) { Copy-Item (Join-Path $root 'config\.env.example') (Join-Path $root 'config\.env'); Write-Host 'Created local config/.env; edit before running.' }
Write-Host 'Import database/schema.sql into MySQL, then run scripts/start.ps1.'
