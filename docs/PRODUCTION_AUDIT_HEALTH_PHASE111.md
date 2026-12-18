# Phase 111 — Production Audit Health Dashboard

New localhost-only, GET-only API: `backend/php/api/orchestrator/production_audit_health.php`. New dashboard: `frontend/pages/production-audit-health/`.

The endpoint samples up to 50–500 latest review records **per stage across all channels combined**, joins them to channel IDs, and counts apparent inconsistencies:
- Script: missing, duplicate or mismatched quality decision event.
- Scene: missing, duplicate or mismatched Phase 108 audit record.
- Image: missing, duplicate or mismatched Phase 108 approval audit record.
- Final video: missing review timestamp or a reviewed media job not marked rendered.

The dashboard shows per-channel sampled records and flagged issues. A channel with zero sampled issues is labeled `no_issues_in_sample`, not “healthy” or “compliant.” A channel with no sampled records is labeled `no_sample`. Because sampling happens globally by stage, older or less active channels may be underrepresented. The channels query is capped at 200 rows; deployments with more channels require pagination. Historical scene/image decisions before Phase 108 are not backfilled. There is no reviewer identity, cryptographic integrity proof, automatic repair, approval, or upload.

No new migration; Phase 108 migration `031_visual_review_audit.sql` is required. Live PHP/MySQL/browser tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_production_audit_health.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_health.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-health/`.
