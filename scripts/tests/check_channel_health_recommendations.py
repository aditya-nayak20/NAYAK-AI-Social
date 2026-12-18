"""Phase 96 static checks: actionable recommendations are read-only."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
helper=(root/"backend/php/services/channel_health_recommendations.php").read_text()
api=(root/"backend/php/api/orchestrator/channel_production_health.php").read_text()
ui=(root/"frontend/pages/pipeline-monitor/channel-health.js").read_text()
checks={
 "No data recommendation": "'no_data'" in helper,
 "Failure recommendation": "'failed_tasks'" in helper,
 "Provider warning recommendation": "'provider_call_overdue'" in helper,
 "Legacy fencing warning": "'missing_fencing_token'" in helper,
 "Queued worker guidance": "'queued_without_running'" in helper,
 "No automatic actions": "'automatic_action'=>false" in helper,
 "Read-only API": "require_method('GET');require_local_request()" in api,
 "Recommendation included": "channel_health_recommendations($r)" in api,
 "UI renders safe text": "item.textContent=" in ui,
 "No action API call": "method:'POST'" not in ui and "method:'POST'" not in helper,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
