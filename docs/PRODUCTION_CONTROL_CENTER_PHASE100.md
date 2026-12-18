# Phase 100 — AI Production Control Center

A new unified read-only dashboard is available at `frontend/pages/control-center/`. It summarizes channels, queued/running/failed tasks, drafts awaiting human review, per-channel operational health scores, Phase 99 risk signals and saved worker heartbeat records.

The localhost-only GET endpoint `backend/php/api/orchestrator/production_control_center.php?days=30` supports 7/30/90-day observation windows. It reuses the Phase 97 shared health calculation and Phase 99 risk classifier. Risk requires saved manual health snapshots; missing history is reported as unknown. Heartbeat records do not confirm live Windows processes. Awaiting review does not mean approval.

**Safety:** No writes, automatic AI execution, retries, rendering or YouTube uploads. This is an operational dashboard, not a content originality or YouTube compliance certification. No new SQL migration, but earlier migrations including Phase 97 history table must be applied.

## Windows rollout

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_production_control_center.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_control_center.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/control-center/`. Source committed to GitHub; no live Windows/XAMPP/MySQL testing performed.
