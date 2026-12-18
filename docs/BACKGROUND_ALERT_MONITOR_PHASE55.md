# Phase 55 — Background Alert Monitoring

Prerequisites: import `database/migrations/022_system_alert_history.sql` after backup; ensure MySQL and existing Phase 53 alert tables are available. Uses the configured local DB credentials in `config/.env`.

Manual one-shot run:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\run-alert-monitor.ps1
```
Explicit opt-in registration (every 15 minutes):
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\install-alert-monitor.ps1
```
Inspect or disable with Windows Task Scheduler (task `NAYAK-AI-Social-Alert-Monitor`). Registration is not automatic on git pull.

The CLI worker acquires a nonblocking file lock, reads current worker/task/test signals, upserts active alert history and marks absent previously recorded alerts resolved. Resolution means **not present in the current snapshot**, not confirmed repaired. It does not call OpenRouter, run agents, retry tasks, render video, publish or send notifications. Logs do not include secrets. Windows live tests pending; no new database migration in Phase 55.
