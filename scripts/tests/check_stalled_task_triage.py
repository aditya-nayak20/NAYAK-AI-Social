"""Phase 88 static regression: human-only stalled task triage."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
sql=(root/"database/migrations/027_stalled_task_triage.sql").read_text(encoding="utf-8")
api=(root/"backend/php/api/orchestrator/stalled_task_triage.php").read_text(encoding="utf-8")
js=(root/"frontend/pages/pipeline-monitor/stalled-task-triage.js").read_text(encoding="utf-8")
html=(root/"frontend/pages/pipeline-monitor/index.html").read_text(encoding="utf-8")
checks={
 "Triage table": "orchestrator_stalled_task_triage" in sql,
 "Explicit write token": "require_write_token()" in api,
 "Local GET": "require_local_request()" in api,
 "Stale running filter": "t.status='running'" in api and "INTERVAL 30 MINUTE" in api,
 "Manual confirmation": "RECORD_STALLED_TASK_TRIAGE" in api and "RECORD_STALLED_TASK_TRIAGE" in js,
 "No task status update": "UPDATE orchestrator_tasks" not in api,
 "No task queue insert": "INSERT INTO orchestrator_tasks" not in api,
 "No automatic retry": "'automatic_retry'=>false" in api,
 "Dashboard included": 'src="stalled-task-triage.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
