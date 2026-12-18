"""Phase 115 audit risk recommendation static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
service=(r/"backend/php/services/audit_risk_recommendations.php").read_text()
api=(r/"backend/php/api/orchestrator/production_audit_risk_indicators.php").read_text()
ui=(r/"frontend/pages/production-audit-risk/risk.js").read_text()
checks={
 "Pure advisory service":'function audit_risk_recommendations(array $channel):array' in service,
 "Missing samples guidance":'record_manual_snapshot' in service,
 "Elevated issue guidance":'inspect_integrity_findings' in service,
 "Trend guidance":'compare_snapshots' in service,
 "Legacy caution":'check_legacy_visual_events' in service,
 "Low sample warning":'continue_manual_review' in service,
 "No automated actions":"'automatic_action'=>false" in service,
 "API integration":'audit_risk_recommendations($item)' in api,
 "Advisory marker":"'recommendations_advisory_only'=>true" in api,
 "DOM-safe rendering":'recommendation.message' in ui and 'textContent' in ui and 'innerHTML' not in ui,
 "No mutation":all(x not in service for x in ["INSERT INTO","UPDATE ","DELETE FROM","curl_exec"]),
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
