"""Phase 99 read-only production risk static regression checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
helper=(r/"backend/php/services/channel_production_risk.php").read_text()
api=(r/"backend/php/api/orchestrator/channel_production_risk.php").read_text()
ui=(r/"frontend/pages/pipeline-monitor/channel-production-risk.js").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "No data is unknown":"'unknown'" in helper and "count($scored)<2" in helper,
 "Risk signals":all(s in helper for s in ["low_latest_health_score","recent_score_decline","failed_tasks_observed","stale_execution_checkpoints","long_running_tasks"]),
 "Not predictive ML":"'predictive_model'=>false" in helper,
 "GET localhost only":"require_method('GET');require_local_request()" in api,
 "Only saved history":"FROM channel_health_history" in api,
 "Bounded per-channel history":"LIMIT 10" in api,
 "No mutations":all(s not in api for s in ["INSERT INTO","UPDATE orchestrator_tasks","DELETE FROM"]),
 "Safe DOM rendering":"heading.textContent=" in ui,
 "Dashboard wired":'src="channel-production-risk.js"' in html,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
