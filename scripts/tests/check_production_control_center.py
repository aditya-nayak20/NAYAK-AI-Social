"""Phase 100 structural checks; not live integration tests."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
api=(r/"backend/php/api/orchestrator/production_control_center.php").read_text()
html=(r/"frontend/pages/control-center/index.html").read_text()
js=(r/"frontend/pages/control-center/control-center.js").read_text()
monitor=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "Read-only localhost endpoint":"require_method('GET');require_local_request()" in api,
 "Health and risk combined":"calculate_channel_health_snapshot($pdo,$days)" in api and "channel_production_risk($history)" in api,
 "Task review counts":"'awaiting_review'" in api,
 "Worker heartbeats":"FROM production_worker_heartbeats" in api,
 "No task or upload mutation":all(x not in api for x in ["INSERT INTO","UPDATE orchestrator_tasks","youtube_upload","DELETE FROM"]),
 "No user-provided HTML injection":"textContent" in js and "innerHTML" not in js,
 "Page script linked":'src="control-center.js"' in html,
 "Navigation linked":'href="../control-center/"' in monitor,
}
for name,passed in checks.items():print(("[PASS] " if passed else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
