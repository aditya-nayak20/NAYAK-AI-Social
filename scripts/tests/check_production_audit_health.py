"""Phase 111 audit health static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_audit_health.php").read_text()
ui=(r/"frontend/pages/production-audit-health/audit-health.js").read_text()
page=(r/"frontend/pages/production-audit-health/index.html").read_text()
checks={
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "All four stages":all(x in api for x in ["'scripts'=>","'scenes'=>","'images'=>","'videos'=>"]),
 "Bounded sample":"$limit>500" in api and "LIMIT " in api,
 "Per channel summary":"$channels[$id]" in api and "total_issues" in api,
 "No DB writes":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "Sample caveat":"'sampled'=>true" in api,
 "DOM-safe":"textContent" in ui and "innerHTML" not in ui,
 "Page wired":'src="audit-health.js"' in page,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
