# Phase 115 — Channel Audit Risk Recommendations

Adds pure procedural PHP guidance `backend/php/services/audit_risk_recommendations.php` to the existing Phase 114 read-only risk API and dashboard.

Each channel response now includes `recommendations` with code, priority, message, and `automatic_action:false`. Signals map to manual follow-ups: run an audit scan when samples are missing; inspect inconsistencies when the sampled issue rate is elevated; compare snapshots when the sampled rate increases; investigate legacy Phase 108 scene/image audit gaps; collect comparable manual snapshots where unavailable; continue normal copyright, content, and YouTube policy review even when the sampled indicator is low.

Recommendations are deterministic, advisory-only and **not a prediction, compliance certification, or publishing authorization**. The API performs no writes and the UI uses DOM-safe text rendering. No SQL migration for Phase 115. Existing Phase 112 migration and manual snapshots are required for meaningful data. Live PHP/MySQL/browser tests have not been run here.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_audit_risk_recommendations.py
E:\xampp\php\php.exe -l backend\php\services\audit_risk_recommendations.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_risk_indicators.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-risk/`.
