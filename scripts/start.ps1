$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location (Join-Path $root 'ai_engine')
python -m uvicorn main:app --host 127.0.0.1 --port 8018
