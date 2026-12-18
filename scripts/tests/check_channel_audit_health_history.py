"""Phase 112 channel audit health history static checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
service=(r/"backend/php/services/production_audit_health_snapshot.php").read_text()
api=(r/"backend/php/api/orchestrator/channel_audit_health_history.php").read_text()
migration=(r/"database/migrations/032_channel_audit_health_history.sql").read_text()
ui=(r/"frontend/pages/channel-audit-history/history.js").read_text()
checks={
 "Shared calculation":"function calculate_production_audit_health(PDO $pdo,int $limit)" in service,
 "Migration":"CREATE TABLE IF NOT EXISTS channel_audit_health_history" in migration,
 "Snapshot uniqueness":"UNIQUE KEY uniq_audit_health_snapshot_channel" in migration,
 "Local only":"require_local_request()" in api,
 "Write token":"require_write_token()" in api,
 "Manual confirmation":"RECORD_AUDIT_HEALTH_SNAPSHOT" in api,
 "Transaction":"$pdo->beginTransaction()" in api and "$pdo->commit()" in api and "$pdo->rollBack()" in api,
 "Read history":"ORDER BY h.id DESC LIMIT " in api,
 "No automatic publishing":"'publishing_enabled'=>false" in api,
 "DOM safe":"textContent" in ui and "innerHTML" not in ui,
 "Explicit UI confirmation":"window.confirm(" in ui and "window.prompt(" in ui,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
