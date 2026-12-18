# Phase 19 — Windows Task Scheduler for content queue

Prerequisites: XAMPP PHP CLI and MySQL, migrations 005 and 008, configured local database credentials. The scheduler uses the same enabled schedules configured in Content Calendar.

1. Pull latest main.
2. Confirm PHP path in `scripts/windows/run-content-scheduler.ps1` (defaults C:\xampp\php\php.exe then E:\xampp\php\php.exe).
3. From PowerShell, run `powershell -NoProfile -File .\scripts\windows\run-content-scheduler.ps1` to test one pass.
4. Only after testing, run `powershell -NoProfile -File .\scripts\windows\install-content-scheduler.ps1` to register a five-minute Windows task.
5. Open Windows Task Scheduler and inspect the task named `NAYAK-AI-Social-Content-Queue`. It runs under the account used to register it; check the Windows task history and PHP error logs.
6. Disable the task in Windows Task Scheduler to stop background dispatch, or disable individual schedules in Content Calendar.

The worker is CLI-only and uses MySQL transactions, row locks, a unique dispatch constraint and a local lock file. It queues **at most 10 due Planner tasks per invocation**. It does not execute AI, render media, connect social accounts or publish anything. Existing due slots may accumulate; disable stale schedules if needed. The script does not require administrator rights if your Windows account can register a user task; permissions depend on local policy. Task registration is **not performed automatically by a Git pull**. Windows runtime testing remains pending.
