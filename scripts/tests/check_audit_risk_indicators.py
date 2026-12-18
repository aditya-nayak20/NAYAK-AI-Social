"""Phase 114 audit risk indicators static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_audit_risk_indicators.php").read_text()
ui=(r/"frontend/pages/production-audit-risk/risk.js").read_text()
page=(r/"frontend/pages/production-audit-risk/index.html").read_text()
checks={
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "Bounded channels":"$limit>200" in api,
 "Bounded history":"LIMIT 20" in api,
 "Comparable sample limit":"$candidate['sample_limit']===$latest['sample_limit']" in api,
 "Zero sample unknown":"no_usable_sample" in api,
 "Four levels":all(x in api for x in ["'unknown'","'high'","'watch'","'low_in_sample'"]),
 "Not predictive":"'predictive_model'=>false" in api,
 "No writes":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "DOM-safe":"textContent" in ui and "innerHTML" not in ui,
 "Page wired":'src="risk.js"' in page,
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
