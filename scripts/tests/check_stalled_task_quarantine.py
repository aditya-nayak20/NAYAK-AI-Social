"""Phase 89 static safety checks for operator-controlled stalled task quarantine."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/stalled_task_quarantine.php").read_text(encoding="utf-8")
ui=(root/"frontend/pages/pipeline-monitor/stalled-task-triage.js").read_text(encoding="utf-8")
checks={
 "Write token required": "require_write_token()" in api,
 "Explicit quarantine phrase": "QUARANTINE_STALLED_TASK" in api and "QUARANTINE_STALLED_TASK" in ui,
 "Worker shutdown assertion": "worker_stopped_confirmed" in api,
 "Provider shutdown assertion": "external_call_stopped_confirmed" in api,
 "Triage do-not-retry required": "$task['decision']!=='do_not_retry'" in api,
 "Only running task": "$task['status']!=='running'" in api,
 "Stale threshold": "TIMESTAMPDIFF(MINUTE" in api and "<30" in api,
 "Retry budget exhausted": "attempts=max_attempts" in api,
 "Optimistic update": "updated_at=?" in api,
 "No requeue": "status='queued'" not in api,
 "No external calls": "curl_exec" not in api and "generate_agent_draft" not in api,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
