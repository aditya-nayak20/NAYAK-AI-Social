# Phase 114 — Channel Audit Risk Indicators

Read-only localhost API: `backend/php/api/orchestrator/production_audit_risk_indicators.php`. Dashboard: `frontend/pages/production-audit-risk/`.

The API reads up to 20 latest manually recorded Phase 112 snapshots for each of up to 200 channels. The latest nonempty sample's issue count/rate and nearest older nonempty snapshot with the same sample limit produce deterministic triage signals:

- **unknown**: no latest usable sample.
- **high**: latest sample has >=5 flagged issues, >=10% flagged issue rate, or comparable issue-rate increase >=5 percentage points.
- **watch**: latest sample has some flagged issues without a high trigger.
- **low_in_sample**: no flagged issues in the latest usable sample and no high trend trigger.

The response exposes signals, thresholds and comparison details. These categories are **not predictive**, do not measure complete channel health or YouTube compliance, and cannot authorize publication. Same sample limit does not ensure same reviewed population. Missing legacy visual audit events can inflate issue counts. No repairs, approvals or publishing actions.

No SQL migration in Phase 114; Phase 112 history migration and manually recorded snapshots required. Live PHP/MySQL/browser testing remains pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_audit_risk_indicators.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_risk_indicators.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-risk/`.
