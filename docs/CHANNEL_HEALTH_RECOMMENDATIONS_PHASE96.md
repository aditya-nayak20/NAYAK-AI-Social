# Phase 96 — Safe AI Production Health Recommendations

`backend/php/services/channel_health_recommendations.php` provides deterministic operator guidance for each channel using the Phase 95 task snapshot. The existing localhost-only, read-only `channel_production_health.php` endpoint now includes `recommendations` in each channel object. The Pipeline Monitor shows priority, issue title and human investigation instructions below the channel score.

Categories: no observed tasks, disabled channel, failed drafts, potentially stalled provider call, legacy task without fencing token, old activity checkpoint, long-running execution, queued tasks with no running work, or no immediate task-health findings. Recommendations are **rule-based**, not AI-generated, and do not prove root cause. Each recommendation has `automatic_action:false`.

**Safety:** No automatic worker restart, task requeue, provider cancellation, channel enablement, video upload or publishing. A stale checkpoint is not a lease expiration. Human review of originality, factual accuracy and YouTube policy compliance is required independently of the operational score.

No new migration is required; Phase 95 prerequisites remain.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_channel_health_recommendations.py
E:\xampp\php\php.exe -l backend\php\services\channel_health_recommendations.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_production_health.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. Code is committed; Windows/MySQL live integration tests have not been run.
