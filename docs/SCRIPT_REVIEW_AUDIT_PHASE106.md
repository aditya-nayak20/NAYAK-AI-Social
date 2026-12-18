# Phase 106 — Script Approval Audit History Dashboard

Read-only history at `frontend/pages/script-review-audit/` shows up to 100 historical script quality approval/rejection events, newest first, with optional project ID filtering. The localhost-only API `backend/php/api/orchestrator/script_review_audit_history.php` joins orchestrator events, script tasks, projects, channels and the current quality review. It decodes Phase 105 JSON notes only when `source=script_review_center`; older or other events are labeled as lacking structured notes.

The event timestamp is the database `orchestrator_events.created_at` value. The dashboard does not claim to know which human clicked the decision, because the existing Phase 105 audit record does not contain a verified reviewer identity. Current quality status is shown separately from historical events. Links open the project inspector; the latest script task may differ from an older audited task.

The dashboard is read-only, does not change reviews, and never uploads. The endpoint does not include raw script drafts or secrets, but review notes may contain operator-entered personal data: keep localhost access restricted. No new SQL migration; existing orchestrator events and quality review tables are required. Live Windows/MySQL/browser tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_script_review_audit_history.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\script_review_audit_history.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/script-review-audit/`.
