$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root 'config\.env'
if (!(Test-Path $envFile)) {
 Copy-Item (Join-Path $root 'config\.env.example') $envFile
 Write-Host 'Created config/.env; edit credentials and create a strong APP_WRITE_TOKEN.'
}
Write-Host 'Import database/schema.sql and database/migrations/002_content_jobs.sql into MySQL.'
Write-Host 'Python: cd ai_engine; python -m pip install -r requirements.txt'
Write-Host 'Start: scripts/start.ps1'
