"""Phase 107 unified production audit structural checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/unified_production_audit.php").read_text()
ui=(r/"frontend/pages/production-audit/unified-audit.js").read_text()
html=(r/"frontend/pages/production-audit/index.html").read_text()
checks={
 "Read only localhost":"require_method('GET');require_local_request()" in api,
 "All four stages":all(s in api for s in ["'scripts'","'scenes'","'images'","'videos'"]),
 "Bounded queries":"$limit>100" in api and "LIMIT '.(int)$limit" in api,
 "Project-scoped prepared filter":"p.id=?" in api and "$q->execute(" in api,
 "Scene reference time warning":"time_is_decision_time" in api and "not review time" in ui,
 "No writes":all(s not in api for s in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "Safe DOM rendering":"textContent" in ui and "innerHTML" not in ui,
 "Review links":"url.searchParams.set('review_item_id'" in ui,
 "Page wired":'src="unified-audit.js"' in html,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
