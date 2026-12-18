"""Phase 109 read-only review audit integrity structural checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/review_audit_integrity.php").read_text()
js=(r/"frontend/pages/review-audit-integrity/integrity.js").read_text()
html=(r/"frontend/pages/review-audit-integrity/index.html").read_text()
checks={
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "Bounded scan":"$limit>500" in api and "LIMIT " in api,
 "Project prepared filter":"p.id=?" in api and "$q->execute($params)" in api,
 "Script event check":"missing_decision_event" in api,
 "Visual event check":"missing_visual_audit" in api and "duplicate_visual_audit" in api,
 "Video timestamp check":"missing_review_timestamp" in api,
 "No repairs":"repairs_performed'=>false" in api and all(s not in api for s in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "Legacy caveat":"Legacy scene/image approvals" in api,
 "DOM safe":"textContent" in js and "innerHTML" not in js,
 "Page wired":'src="integrity.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
