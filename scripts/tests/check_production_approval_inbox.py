"""Phase 101 read-only approval inbox static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_approval_inbox.php").read_text()
html=(r/"frontend/pages/approval-center/index.html").read_text()
js=(r/"frontend/pages/approval-center/approval-center.js").read_text()
checks={
 "Local read-only endpoint":"require_method('GET');require_local_request()" in api,
 "Script quality reviews":"orchestrator_quality_reviews" in api and "needs_review" in api,
 "Scene reviews":"orchestrator_script_scenes" in api and "pending_review" in api,
 "Image reviews":"orchestrator_scene_images" in api and "generated" in api,
 "Final video reviews":"orchestrator_video_final_reviews" in api and "m.status='rendered'" in api,
 "Bounded inbox":"$limit>100" in api and "LIMIT " in api,
 "No automatic mutation":all(x not in api for x in ["UPDATE ","INSERT INTO","DELETE FROM"]),
 "DOM safe":"textContent" in js and "innerHTML" not in js,
 "Dashboard wired":'src="approval-center.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
