# Phase 117 — Audit Action Progress Dashboard

New read-only localhost API: `backend/php/api/orchestrator/production_audit_action_progress.php`. New UI: `frontend/pages/production-audit-action-progress/`.

The API provides exact grouped status counts for the selected scope, a bounded list of up to 200 recent actions and up to 800 channel/status grouped rows. Filters: optional positive `channel_id`, `status` in `all|open|in_progress|completed|dismissed`, `limit` 1–200 (default 50). Channel breakdown can be truncated at 800 grouped rows; this is explicitly flagged. Recent action list is always capped. No action mutations or background jobs.

Counts represent self-reported manual tracker statuses, **not verified review quality, resolved compliance issues, or permission to publish**. The UI uses textContent rather than HTML injection. Phase 116 migration 033 and its existing data are required. No new SQL migration in Phase 117.

After updating the repository:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_audit_action_progress.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_action_progress.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-progress/`. Live Windows/PHP/MySQL/browser tests have not been run here.
