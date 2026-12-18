"""Phase 94 static regression checks for read-only worker reliability."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/worker_reliability_report.php").read_text()
js=(root/"frontend/pages/pipeline-monitor/worker-reliability.js").read_text()
html=(root/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "Read-only GET": "require_method('GET');require_local_request()" in api,
 "Day range validated": "$days>90" in api,
 "Channel filter validated": "Invalid channel_id" in api,
 "Channel agent grouping": "GROUP BY p.channel_id,c.name,t.agent" in api,
 "Failure counts": "AS failed" in api,
 "Timeout warnings": "AS activity_overdue" in api and "AS runtime_overdue" in api,
 "Provider warning": "AS provider_call_overdue" in api,
 "Execution duration": "avg_observed_execution_seconds" in api,
 "No auto recovery": "'automatic_recovery'=>false" in api,
 "No DB mutations": "UPDATE orchestrator_tasks" not in api and "DELETE FROM" not in api,
 "Dashboard linked": 'src="worker-reliability.js"' in html,
 "UI renders warnings": "a.activity_overdue" in js,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
