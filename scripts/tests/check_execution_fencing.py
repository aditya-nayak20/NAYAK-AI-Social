"""Phase 90 static checks for worker execution token fencing."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
sql=(root/"database/migrations/028_task_execution_fencing.sql").read_text(encoding="utf-8")
run=(root/"backend/php/api/orchestrator/run_once.php").read_text(encoding="utf-8")
quarantine=(root/"backend/php/api/orchestrator/stalled_task_quarantine.php").read_text(encoding="utf-8")
checks={
 "Migration token": "execution_token CHAR(32)" in sql,
 "Claim creates random token": "bin2hex(random_bytes(16))" in run,
 "Claim stores token": "execution_token=?,execution_started_at=UTC_TIMESTAMP()" in run,
 "Success fenced": "status='running' AND execution_token=?" in run and "status='awaiting_review'" in run,
 "Failure fenced": "status='failed',execution_token=NULL" in run and "AND execution_token=?" in run,
 "Quarantine revokes token": "attempts=max_attempts,execution_token=NULL" in quarantine,
 "Ownership conflict surfaced": "ownership_lost" in run,
 "No public publishing": "publishing_enabled'=>false" in run,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
