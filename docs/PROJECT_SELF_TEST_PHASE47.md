# Phase 47 — Safe Project Smoke Tests

After pulling main, run from PowerShell:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\test-project-smoke.ps1
```

The script makes **GET requests only** to localhost FastAPI health, PHP setup check, diagnostics, worker health, pipeline monitor and recovery overview. It validates expected JSON response fields, prints PASS/FAIL and exits 1 if any check fails. It does not test real OpenRouter inference, video generation, OAuth, uploads or publishing.

The Pipeline Monitor also exposes a **Run structural checks** button backed by `smoke_readiness.php`. It checks PHP extensions, MySQL connectivity and required schema tables without writing to the database. No new migrations.

Ensure XAMPP Apache/MySQL and FastAPI are running. Windows end-to-end validation has not yet been performed.
