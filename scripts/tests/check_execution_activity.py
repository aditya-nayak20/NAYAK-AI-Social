"""Phase 91 offline static checks for fenced activity monitoring."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
sql=(r/"database/migrations/029_task_execution_activity.sql").read_text()
helper=(r/"backend/php/services/task_execution_activity.php").read_text()
run=(r/"backend/php/api/orchestrator/run_once.php").read_text()
api=(r/"backend/php/api/orchestrator/execution_activity.php").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "Activity timestamp schema":"execution_activity_at DATETIME" in sql,
 "Stage schema":"execution_stage VARCHAR(32)" in sql,
 "Token-fenced checkpoints":"AND execution_token=?" in helper,
 "Provider start checkpoint":"'provider_call'" in run,
 "Provider return checkpoint":"'provider_returned'" in run,
 "Saving checkpoint":"'saving'" in run,
 "Read-only API":"require_method('GET');require_local_request()" in api,
 "No auto reset":"automatic_recovery'=>false" in api,
 "No lease claim":"lease_renewal_enabled'=>false" in api,
 "UI linked":'src="execution-activity.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
