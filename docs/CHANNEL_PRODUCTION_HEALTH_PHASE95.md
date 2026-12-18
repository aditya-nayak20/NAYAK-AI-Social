# Phase 95 — Multi-Channel Production Health Score

The read-only `backend/php/api/orchestrator/channel_production_health.php` endpoint calculates an explainable operational health score for **every channel**, including disabled channels and channels with no tasks, using the `channel_production_health_score()` helper. The Pipeline Monitor displays score, grade and penalty reasons with a 7/30/90-day window.

**Heuristic v1:** Start at 100. Subtract up to 40 points for failed tasks as a share of terminal outcomes (failed + awaiting_review), up to 20 for running tasks with 30+ minutes since last checkpoint, up to 15 for 60+ minutes runtime, up to 15 for potentially stalled provider calls, and up to 10 for missing execution fencing tokens. Each running-task penalty is proportional to the current running-task count; penalty categories can overlap intentionally. Clamp to 0–100. 85–100 = healthy, 65–84 = watch, 0–64 = attention. If zero tasks exist in the selected window, return `score:null` and `grade:no_data`. A channel with only queued tasks can still show 100 because this is an **observed failure/timeout heuristic**, not a readiness guarantee.

**Important:** This is not a validated reliability SLO, YouTube policy compliance score, content originality assessment, monetization eligibility, or a guarantee of channel safety. It never uploads, retries, requeues, publishes or automatically changes channel settings. Task counts use creation date in the selected UTC window; runtime flags use current DB timestamps. Migrations 028 and 029 are prerequisites; no new migration for Phase 95.

**Windows:**

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_channel_production_health.py
E:\xampp\php\php.exe -l backend\php\services\channel_production_health.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_production_health.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. No Windows/MySQL integration test has been run.
