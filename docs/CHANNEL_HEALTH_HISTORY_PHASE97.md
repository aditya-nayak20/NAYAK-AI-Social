# Phase 97 — Multi-Channel Production Health History

Migration `database/migrations/030_channel_health_history.sql` adds an append-only `channel_health_history` table, with a snapshot ID, channel, observation window, score/grade and operational counts. Snapshots are recorded only on a localhost POST with `X-App-Token` and exact confirmation `RECORD_CHANNEL_HEALTH_SNAPSHOT`. One transaction saves the scores of all channels; GET returns the latest 200 records for a selected 7/30/90-day window. The dashboard has **Refresh saved history** and **Record snapshot (manual)** buttons.

The shared read-only calculation in `backend/php/services/channel_health_snapshot.php` is used by both the live Phase 95 score API and the Phase 97 snapshot API, avoiding divergent score formulas. Snapshot history stores a point-in-time heuristic and does not update automatically. There is no automatic task reset, retry, upload or publishing. Scores do not certify YouTube compliance, content originality or monetization eligibility. Existing records are deleted if their channel is deleted due to the FK `ON DELETE CASCADE`.

**Windows rollout** (back up database first):

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\030_channel_health_history.sql"
python scripts/tests/check_channel_health_history.py
E:\xampp\php\php.exe -l backend\php\services\channel_health_snapshot.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_production_health.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_health_history.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. Code committed; Windows/MySQL live tests have not been run.
