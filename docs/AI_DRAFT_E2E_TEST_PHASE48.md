# Phase 48 — Opt-in End-to-End Draft Pipeline Test

This phase adds `scripts/windows/test-ai-draft-pipeline.ps1`. By default it performs a **dry run** with no database changes. To execute a real draft pipeline, create a **dedicated test project**, stop/disable the Windows Agent Worker and other orchestrator consumers, ensure the global queue is empty, configure a local APP_WRITE_TOKEN environment variable and run:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
$env:APP_WRITE_TOKEN = '<your existing local token>'
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\test-ai-draft-pipeline.ps1 -Execute -ProjectId 123
```

Replace 123 with the dedicated test project ID. The script checks the recent task list for queued/running tasks, creates a Planner task via the authenticated localhost API, then invokes run_once three times. It verifies **exact task IDs and agent sequence** Planner → Script → SEO, each ending in `awaiting_review`. Script and SEO call the configured OpenRouter provider and may consume quota or incur charges. No video rendering, approval or upload.

**Concurrency warning:** The orchestrator uses a global queue, and the recent task list is limited to 100. The preflight is not an atomic lock. Do not run against a busy/shared instance; disable all other orchestrator consumers and inspect the full queue first. If a task fails, inspect logs and recovery dashboard; do not blindly rerun or create duplicate drafts.

No new migration; requires existing schema and running Apache, MySQL and FastAPI. Windows live execution is pending.
