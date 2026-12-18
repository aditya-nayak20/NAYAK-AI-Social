"""Phase 104 script review panel static regression checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/script_quality_review_detail.php").read_text()
js=(r/"frontend/pages/pipeline-monitor/script-quality-review.js").read_text()
pipeline=(r/"frontend/pages/pipeline-monitor/video-pipeline.js").read_text()
deep=(r/"frontend/pages/pipeline-monitor/approval-deeplink.js").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "Project and task scoped":"t.id=? AND t.project_id=? AND t.agent='script'" in api,
 "Draft and quality data":"result_json" in api and "warnings_json" in api,
 "No DB mutation":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "DOM text only":"draft.textContent=" in js and "warnings.textContent=" in js,
 "Exact script card ID":"panel.dataset.reviewScriptId=String(taskId)" in js,
 "Project inspection loads panel":"await renderScriptQualityReview(" in pipeline,
 "Deep link matches script ID":"node.dataset.reviewScriptId===context.item" in deep,
 "Panel included":'id="video-script-quality-review"' in html and 'src="script-quality-review.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
