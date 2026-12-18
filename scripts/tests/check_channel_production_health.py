"""Phase 95 static checks for explainable read-only health scoring."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
service=(root/"backend/php/services/channel_production_health.php").read_text()
api=(root/"backend/php/api/orchestrator/channel_production_health.php").read_text()
html=(root/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "No data returns null": "'score'=>null" in service,
 "Score clamped": "max(0,100-" in service,
 "Failure penalty": "$failurePenalty" in service,
 "Timeout penalty": "$activityPenalty" in service and "$runtimePenalty" in service,
 "Explainable reasons": "'reasons'=>$reasons" in service,
 "Read only localhost": "require_method('GET');require_local_request()" in api,
 "All channels retained": "FROM channels c LEFT JOIN projects p" in api,
 "No data filtered by JOIN": "t.created_at>=?" in api,
 "No publishing": "'publishing_enabled'=>false" in api,
 "No task mutation": "UPDATE orchestrator_tasks" not in api,
 "Dashboard linked": 'src="channel-health.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
