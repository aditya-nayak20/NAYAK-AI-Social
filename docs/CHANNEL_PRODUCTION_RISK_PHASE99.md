# Phase 99 — Channel Production Risk Indicators

This feature computes **explainable rule-based operational risk**, not a calibrated predictive AI forecast. The localhost-only GET endpoint `backend/php/api/orchestrator/channel_production_risk.php?days=30` reads up to 10 saved manual Phase 97 snapshots per channel for the selected 7/30/90-day window. At least two scored snapshots are required; otherwise the result is `unknown`.

Signals: latest score below 65, decline of at least 5 points, observed failed tasks, stale worker checkpoints, and long-running tasks. Risk level is `high` when score is below 65 or at least three signals are present, `watch` when one or two other signals are present, otherwise `low`. The dashboard displays signals and operator-only investigation guidance. Scores may be biased by snapshot timing and overlapping windows. This does not predict future failures, certify YouTube compliance, or authorize uploads.

No automatic retries, task takeover, publishing, or DB writes. No new migration; Phase 97 migration 030 and manually recorded snapshots are required.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_channel_production_risk.py
E:\xampp\php\php.exe -l backend\php\services\channel_production_risk.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_production_risk.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. Code committed; live Windows/MySQL testing remains pending.
