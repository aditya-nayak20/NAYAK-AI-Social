"""Phase 93 static checks: read-only timeout alerts and snapshot compatibility."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
e=(root/"backend/php/services/system_alert_evaluator.php").read_text(encoding="utf-8")
c=(root/"backend/php/services/task_execution_timeout.php").read_text(encoding="utf-8")
history=(root/"backend/php/api/orchestrator/alert_history.php").read_text(encoding="utf-8")
checks={
 "Shared classifier included": "require_once __DIR__.'/task_execution_timeout.php'" in e,
 "No connection override": "$pdo=db();" not in e,
 "Timeout assessment used": "classify_task_execution_timeout($task)" in e,
 "Stable aggregated alert source": "'source'=>$agent" in e,
 "Stable warning type": "'type'=>'execution_'.$code" in e,
 "Only running tasks inspected": "WHERE t.status='running'" in e,
 "Provider warning included": "provider_call_may_still_be_running" in c,
 "No takeover": "'safe_to_takeover'=>false" in c,
 "Existing snapshot uses evaluator": "evaluate_system_alerts($pdo)" in history,
 "Existing snapshot uses stable hash": "hash('sha256',$a['type'].'|'.$a['source'])" in history,
 "No queue mutation": "UPDATE orchestrator_tasks" not in e,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
