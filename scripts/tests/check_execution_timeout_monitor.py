"""Phase 92 static regression: monitoring does not grant task ownership."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
helper=(root/"backend/php/services/task_execution_timeout.php").read_text()
api=(root/"backend/php/api/orchestrator/execution_activity.php").read_text()
ui=(root/"frontend/pages/pipeline-monitor/execution-activity.js").read_text()
checks={
 "Conservative warning thresholds": "1800" in helper and "3600" in helper,
 "Provider-call warning": "provider_call_may_still_be_running" in helper,
 "Legacy token warning": "legacy_missing_fencing_token" in helper,
 "No takeover permission": "'safe_to_takeover'=>false" in helper,
 "No false lease expiration": "'lease_expired'=>null" in helper,
 "Read-only API": "require_method('GET');require_local_request()" in api,
 "No automatic takeover": "'automatic_takeover'=>false" in api,
 "UI displays warnings": "timeout_monitor.warning_codes" in ui,
 "No queue mutation": "UPDATE orchestrator_tasks" not in helper+api,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
