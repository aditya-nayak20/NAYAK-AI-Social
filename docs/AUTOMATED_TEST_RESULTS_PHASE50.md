# Phase 50 — Automatic Pipeline Test Result Recording

Phase 48's opt-in PowerShell E2E test now sends a **best-effort** authenticated POST to `backend/php/api/orchestrator/test_results.php` after a real test run. It records `passed` only after all Planner, Script and SEO responses match the expected task IDs, agent sequence and `awaiting_review` state. On errors after a task was confirmed created, it records `incomplete` if no stage was verified, otherwise `failed`. Preflight failures and dry runs do not write test history.

## Prerequisites
- Import existing migration `database/migrations/021_pipeline_test_runs.sql` after backing up MySQL.
- Use a dedicated test project and ensure the orchestrator global queue is **completely empty**.
- Stop/disable all background Agent Workers and any competing orchestrator consumers. The script's recent-100-tasks check is not an atomic lock.
- Configure APP_WRITE_TOKEN in your current PowerShell session; start Apache, MySQL and FastAPI.
- Script and SEO can use OpenRouter API quota.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\test-ai-draft-pipeline.ps1
# Dry run above does not create or record anything.
$env:APP_WRITE_TOKEN = '<your existing token>'
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\test-ai-draft-pipeline.ps1 -Execute -ProjectId 123
```

Replace 123 with a dedicated test project ID. If recording fails, the test result itself remains unchanged and a warning is shown. A failed HTTP request may have created a task despite no returned ID: inspect the database before rerunning. Test results are recorded observations, not independently verified audits. No video rendering, approval or upload is performed. No new migration in Phase 50. Windows execution remains unverified.
