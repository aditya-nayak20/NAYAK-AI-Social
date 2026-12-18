"""Phase 77: offline guardrails for safe task recovery; no API requests."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
retry=(root/"backend/php/api/orchestrator/pipeline_manual_retry.php").read_text(encoding="utf-8")
investigate=(root/"backend/php/api/orchestrator/task_investigation.php").read_text(encoding="utf-8")
checks={
 "Retry requires token": "require_write_token()" in retry,
 "Retry requires explicit confirmation": "RETRY_FAILED_PIPELINE_TASK" in retry,
 "Retry only permits failed tasks": "$task['status']!=='failed'" in retry,
 "Retry enforces attempts limit": "$task['attempts']>=(int)$task['max_attempts']" in retry,
 "Retry checks paused channel": "$task['paused']" in retry,
 "Retry checks enabled channel": "$task['channel_enabled']" in retry,
 "Investigation is GET-only": "require_method('GET')" in investigate,
 "Investigation is localhost-only": "require_local_request()" in investigate,
 "Investigation does not update tasks": "UPDATE orchestrator_tasks" not in investigate and "DELETE FROM" not in investigate,
 "Investigation includes task events": "FROM orchestrator_events" in investigate,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
