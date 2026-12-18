"""Phase 85 static contract check for bounded transaction retry."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
helper=(root/"backend/php/services/queue_transaction_retry.php").read_text(encoding="utf-8")
probe=(root/"backend/php/cli/probe_queue_lock.php").read_text(encoding="utf-8")
harness=(root/"scripts/tests/test_queue_lock_contention.py").read_text(encoding="utf-8")
checks={
 "Deadlock/timeout classification":all(x in helper for x in ["1205","1213","40001","41000"]),
 "Bounded max attempts": "$maxAttempts>3" in helper,
 "Requires fresh transaction": "if($pdo->inTransaction())" in helper,
 "Rollback on exception": "if($pdo->inTransaction())$pdo->rollBack()" in helper,
 "Retry only transient errors": "!queue_is_transient_lock_error($e)" in helper,
 "Backoff after rollback": "usleep(" in helper,
 "Read-only probe uses wrapper": "queue_transaction_retry($pdo" in probe,
 "Probe does not update tasks": "UPDATE orchestrator_tasks" not in probe and "INSERT INTO orchestrator_tasks" not in probe,
 "Harness expects read-only commit": 'detail.get("read_only") is True' in harness,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
