# Phase 98 — Channel Health Trend Analysis

A localhost-only, read-only endpoint `backend/php/api/orchestrator/channel_health_trends.php?days=30` compares the **two latest scored manual snapshots** for each channel and the same 7/30/90-day observation window. It returns `improving` (delta >= +5), `declining` (delta <= -5), `stable` (between -4 and +4), or `insufficient_data` (fewer than two scored snapshots). The response also contains the latest 10 scores, number of saved snapshots and latest snapshot timestamp. The Pipeline Monitor includes a **Channel Health Trends** section.

No new database migration is needed; Phase 97 migration `030_channel_health_history.sql` must already be applied and snapshots must have been recorded manually. A score delta is not evidence of a causal improvement, a validated service-level objective, content originality or YouTube compliance. This feature never writes snapshots, retries tasks, or publishes videos.

## Windows setup

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_channel_health_trends.py
E:\xampp\php\php.exe -l backend\php\services\channel_health_trend.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_health_trends.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. Code committed; Windows/MySQL live integration testing not performed.
