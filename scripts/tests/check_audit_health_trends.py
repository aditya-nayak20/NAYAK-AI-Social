"""Phase 113 static checks for read-only sampled audit trend comparisons."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_audit_health_trends.php").read_text()
ui=(r/"frontend/pages/production-audit-health-trends/trends.js").read_text()
page=(r/"frontend/pages/production-audit-health-trends/index.html").read_text()
checks={
 "Local GET only":"require_method('GET');require_local_request()" in api,
 "Channel filter":"h.channel_id=?" in api,
 "Bounded query":"$limit>100" in api and "LIMIT " in api,
 "Comparable limits":"$last['sample_limit']===$previous['sample_limit']" in api,
 "Zero sample guard":"$last['reviewed']>0&&$previous['reviewed']>0" in api,
 "Deterministic percentage":"round($issues*100/$reviewed,2)" in api,
 "No DB mutation":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "Sample caveat":"'sampled'=>true" in api,
 "DOM safe":"textContent" in ui and "innerHTML" not in ui,
 "Page wired":'src="trends.js"' in page,
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
