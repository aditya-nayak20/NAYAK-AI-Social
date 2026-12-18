"""Phase 112 static checks: manual sampled history only."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
sql=(r/"database/migrations/032_production_audit_health_history.sql").read_text()
api=(r/"backend/php/api/orchestrator/production_audit_health_history.php").read_text()
js=(r/"frontend/pages/production-audit-health-history/history.js").read_text()
checks={
 "Schema":'CREATE TABLE IF NOT EXISTS production_audit_health_history' in sql,
 "Unique per channel snapshot":'uniq_audit_health_snapshot_channel' in sql,
 "Local only":'require_local_request()' in api,
 "Manual token":'require_write_token()' in api,
 "Explicit confirmation":'RECORD_AUDIT_HEALTH_SNAPSHOT' in api,
 "Shared calculation":'calculate_production_audit_health' in api,
 "Transactional inserts":'$pdo->beginTransaction()' in api and '$pdo->commit()' in api,
 "Read-only history":"if($_SERVER['REQUEST_METHOD']==='GET')" in api,
 "No auto publish": "'publishing_enabled'=>false" in api,
 "Correct token header":"'X-App-Token':token" in js,
 "Safe rendering":'textContent' in js and 'innerHTML' not in js,
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
