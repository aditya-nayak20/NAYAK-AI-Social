"""Read-only integration inventory for late-stage NAYAK AI Social modules.

This is a structural audit, NOT a live MySQL or end-to-end test.
"""
from pathlib import Path
import json
import re
import sys
from datetime import datetime, timezone

ROOT=Path(__file__).resolve().parents[2]
checks=[]
def check(name,paths,needles=()):
    missing=[str(p) for p in paths if not (ROOT/p).is_file()]
    content="\n".join((ROOT/p).read_text(encoding="utf-8") for p in paths if (ROOT/p).is_file())
    absent=[needle for needle in needles if needle not in content]
    checks.append({"name":name,"passed":not missing and not absent,
                   "missing_files":missing,"missing_markers":absent})
check("Phase 80-83 channel queue",[
 "database/migrations/023_channel_round_robin.sql",
 "database/migrations/024_channel_agent_queue_policies.sql",
 "backend/php/services/channel_queue_capacity.php",
 "backend/php/api/orchestrator/run_once.php"])
check("Phase 85 retry guard",["backend/php/services/queue_transaction_retry.php"],
 ["queue_is_transient_lock_error","queue_transaction_retry"])
check("Phase 86-87 idempotency",[
 "database/migrations/025_task_idempotency.sql",
 "database/migrations/026_task_handoffs.sql",
 "backend/php/api/orchestrator/index.php"],["idempotency_key"])
check("Phase 88-90 fencing and triage",[
 "database/migrations/027_stalled_task_triage.sql",
 "database/migrations/028_task_execution_fencing.sql",
 "backend/php/api/orchestrator/stalled_task_quarantine.php"])
check("Phase 91-93 activity and timeout",[
 "database/migrations/029_task_execution_activity.sql",
 "backend/php/services/task_execution_activity.php",
 "backend/php/services/task_execution_timeout.php",
 "backend/php/services/system_alert_evaluator.php"],["classify_task_execution_timeout"])
check("Phase 94 worker report",[
 "backend/php/api/orchestrator/worker_reliability_report.php",
 "frontend/pages/pipeline-monitor/worker-reliability.js"])
check("Phase 95-96 health and recommendations",[
 "backend/php/api/orchestrator/channel_production_health.php",
 "backend/php/services/channel_production_health.php",
 "backend/php/services/channel_health_recommendations.php",
 "frontend/pages/pipeline-monitor/channel-health.js"],["channel_health_recommendations"])
check("Phase 97 health history",[
 "database/migrations/030_channel_health_history.sql",
 "backend/php/services/channel_health_snapshot.php",
 "backend/php/api/orchestrator/channel_health_history.php",
 "frontend/pages/pipeline-monitor/channel-health-history.js"],["RECORD_CHANNEL_HEALTH_SNAPSHOT"])
check("Safety: localhost + token-gated history write",[
 "backend/php/api/orchestrator/channel_health_history.php"],
 ["require_local_request()","require_write_token()"])
check("Safety: manual private upload gate",[
 "backend/php/api/publishing/youtube_upload.php"],[])
report={"generated_at":datetime.now(timezone.utc).isoformat(),
        "scope":"static_file_and_contract_inventory_only",
        "passed":sum(x["passed"] for x in checks),"total":len(checks),
        "checks":checks,
        "not_verified":["Windows XAMPP execution","SQL migration application",
        "MySQL foreign-key compatibility","FastAPI/OpenRouter network calls",
        "FFmpeg rendering","YouTube OAuth/private upload","runtime concurrency"]}
print(json.dumps(report,indent=2))
sys.exit(0 if report["passed"]==report["total"] else 1)
