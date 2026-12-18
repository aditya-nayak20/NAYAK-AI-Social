"""Phase 105 human script decision structural regression checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/script_quality_decision.php").read_text()
ui=(r/"frontend/pages/pipeline-monitor/script-quality-review.js").read_text()
checks={
 "POST localhost token":"require_method('POST');require_local_request();require_write_token()" in api,
 "Project-scoped script task":"t.id=? AND t.project_id=? AND t.agent='script'" in api,
 "Pending-only single-use":"quality_status']!=='needs_review'" in api and "status='needs_review'" in api,
 "Rejection notes enforced":"$decision==='rejected'&&mb_strlen($notes)<10" in api,
 "Explicit confirmation":"'REVIEW_SCRIPT_QUALITY'" in api and "window.confirm(" in ui,
 "Transactional event audit":"$pdo->beginTransaction()" in api and "INSERT INTO orchestrator_events" in api and "$pdo->commit()" in api,
 "No upload call":"youtube_upload" not in api and "youtube_upload" not in ui,
 "Manual review buttons":"Approve script quality" in ui and "Reject script quality" in ui,
 "Safe UI updates":"textContent" in ui and "innerHTML" not in ui,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
