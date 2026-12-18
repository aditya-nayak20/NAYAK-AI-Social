"""Phase 86 offline contract checks for manual Planner request idempotency."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
sql=(root/"database/migrations/025_task_idempotency.sql").read_text(encoding="utf-8")
php=(root/"backend/php/api/orchestrator/index.php").read_text(encoding="utf-8")
js=(root/"frontend/pages/orchestrator/orchestrator.js").read_text(encoding="utf-8")
checks={
 "Unique request key": "idempotency_key CHAR(36)" in sql and "PRIMARY KEY" in sql,
 "Unique task receipt": "task_id BIGINT UNSIGNED NOT NULL UNIQUE" in sql,
 "Request fingerprint": "hash('sha256'" in php,
 "Same-key payload conflict": "IDEMPOTENCY_CONFLICT" in php,
 "Replay before capacity gate": php.index("if($existing)")<php.index("assert_channel_queue_capacity("),
 "Receipt in same transaction": php.index("INSERT INTO orchestrator_task_idempotency")<php.index("$pdo->commit();",php.index("INSERT INTO orchestrator_task_idempotency")),
 "Browser UUID": "crypto.randomUUID()" in js,
 "Browser retries reuse UUID": "plannerPending.fingerprint!==fingerprint" in js,
 "Browser sends key": "idempotency_key:plannerPending.key" in js,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
