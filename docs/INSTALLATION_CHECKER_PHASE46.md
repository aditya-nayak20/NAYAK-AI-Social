# Phase 46 — Read-only Windows Installation Checker

Run `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\check-installation.ps1` from the project root. The script checks available PHP, Python, Python FastAPI dependencies, FFmpeg, the environment file, project structure, optional Scheduled Tasks and local FastAPI health. It prints statuses and suggested next steps; it never installs packages or changes tasks.

The Pipeline Monitor includes a PHP setup-check panel backed by `backend/php/api/orchestrator/setup_check.php`, localhost-only GET. It verifies PHP extensions, DB connection and representative tables from migrations 009, 015, 019 and 020. The endpoint does not reveal secrets, execute migrations or launch processes. It cannot inspect Windows PATH or Python packages; use the PowerShell checker for those.

Back up your database before manually importing missing migrations. No new migration in Phase 46. Windows end-to-end validation pending.
