# Phase 116 — Manual Audit Risk Action Tracker

Migration: `database/migrations/033_audit_risk_actions.sql`. API: `backend/php/api/orchestrator/production_audit_risk_actions.php`. Dashboard: `frontend/pages/production-audit-risk-actions/`.

GET (localhost only) returns up to 200 latest actions for a required channel ID and up to 500 latest status events for those actions. POST requires the local `X-App-Token` write token, notes of 10–1000 bytes, and an explicit operation-specific confirmation. Create validates that the supplied Phase 112 snapshot ID belongs to the selected channel and that the recommendation code is one of the known Phase 115 codes. The action starts `open`. Status changes are row-locked and append an event transactionally. Valid statuses: `open`, `in_progress`, `completed`, `dismissed`.

**Limits:** This is an operational manual log, not cryptographically tamper-proof. Token authentication does not identify a specific reviewer. The tracker records human-entered progress but does not verify that the review actually happened. It does not automatically repair audit records, approve content or publish videos. Existing Phase 112 snapshots and migration 032 are prerequisites. History events are capped at 500; older events may not appear in the dashboard.

Back up MySQL before applying migration 033:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p nayak_ai_social < database\migrations\033_audit_risk_actions.sql"
python scripts/tests/check_audit_risk_actions.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_risk_actions.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-risk-actions/`. Live PHP/MySQL/browser tests have not been executed here.
