"""Phase 106 script quality audit dashboard static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/script_review_audit_history.php").read_text()
ui=(r/"frontend/pages/script-review-audit/audit-history.js").read_text()
html=(r/"frontend/pages/script-review-audit/index.html").read_text()
checks={
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "Script quality event filter":"t.agent='script'" in api and "'quality_approved','quality_rejected'" in api,
 "Optional project prepared filter":"t.project_id=?" in api and "$q->execute($params)" in api,
 "Bounded history":"$limit>100" in api and "LIMIT '.(int)$limit" in api,
 "Legacy notes explicit":"legacy_or_other" in api and "review_notes" in api,
 "No mutations":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "DOM safe":"textContent" in ui and "innerHTML" not in ui,
 "Project navigation":"url.searchParams.set('project_id'" in ui,
 "Dashboard wired":'src="audit-history.js"' in html,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
