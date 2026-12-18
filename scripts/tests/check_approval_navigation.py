"""Phase 102 approval deep-link static regression."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_approval_inbox.php").read_text()
inbox=(r/"frontend/pages/approval-center/approval-center.js").read_text()
deep=(r/"frontend/pages/pipeline-monitor/approval-deeplink.js").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "Project ID in inbox rows":"p.id AS project_id" in api,
 "Safe URLSearchParams":"url.searchParams.set('project_id'" in inbox,
 "Link rather than automatic approval":"link.textContent='Open project review'" in inbox,
 "Strict positive ID validation":"/^[1-9][0-9]{0,14}$/" in deep,
 "Project input prefill":"input.value=project" in deep,
 "Manual inspect required":"inspect.focus()" in deep and "inspect.click()" not in deep,
 "No write calls":"fetch(" not in deep and "fetch(" not in inbox.replace("fetch('../../../backend/php/api/orchestrator/production_approval_inbox.php?limit=50'",""),
 "Page script wired":'src="approval-deeplink.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
