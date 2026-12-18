"""Phase 83 offline regression: every known task queue writer uses admission gate."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
paths=[
 "backend/php/api/orchestrator/index.php",
 "backend/php/api/orchestrator/schedule_tick.php",
 "backend/php/cli/schedule_worker.php",
 "backend/php/api/orchestrator/quality_revise.php",
 "backend/php/api/orchestrator/strategy_pipeline.php",
 "backend/php/api/orchestrator/run_once.php",
 "backend/php/api/orchestrator/retry.php",
 "backend/php/api/orchestrator/pipeline_manual_retry.php",
]
helper=(root/"backend/php/services/channel_queue_capacity.php").read_text(encoding="utf-8")
checks={
 "Transactional guard": "inTransaction()" in helper,
 "Serialized cursor lock": "FOR UPDATE" in helper and "orchestrator_channel_dispatch_cursor" in helper,
 "Policy threshold": "max_queued" in helper,
 "Counts queued only": "t.status='queued'" in helper,
 "Capacity exception": "CHANNEL_QUEUE_CAPACITY_REACHED" in helper,
}
for path in paths:
 source=(root/path).read_text(encoding="utf-8")
 checks[path]="assert_channel_queue_capacity(" in source and "channel_queue_capacity.php" in source
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
