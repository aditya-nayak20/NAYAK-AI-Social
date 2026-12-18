# Phase 113 — Channel Audit Health Trend Analysis

New localhost-only, GET-only endpoint: `backend/php/api/orchestrator/production_audit_health_trends.php`. New dashboard: `frontend/pages/production-audit-health-trends/`.

Provide a positive `channel_id`, optional `limit` (2–100, default 30), and optional `sample_limit` (1–500). The API returns manually recorded Phase 112 snapshots in chronological order, per-snapshot reviewed and issue totals, and an issue rate `100 * issues / reviewed` when reviewed > 0. The latest-vs-previous comparison is only calculated if both records have the same per-stage sample limit and nonzero reviewed counts. A negative percentage-point delta is labeled `fewer_issues_in_sample`; positive is `more_issues_in_sample`; zero is unchanged.

**Limitations:** Identical sample limits do not guarantee identical underlying reviewed populations. Different sampling dates, workflow volumes, and legacy audit records affect rates. These are descriptive observations, not predictions, compliance certifications, or proof of improved production quality. No writes, repairs, approvals, rendering or uploads.

Requires the Phase 112 migration `032_production_audit_health_history.sql` and existing manually recorded snapshots. No new SQL migration for Phase 113. Live PHP/MySQL/browser tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_audit_health_trends.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_health_trends.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-health-trends/`.
