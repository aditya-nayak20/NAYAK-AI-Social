"""Phase 116 static regression checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
sql=(r/"database/migrations/033_audit_risk_actions.sql").read_text()
api=(r/"backend/php/api/orchestrator/production_audit_risk_actions.php").read_text()
js=(r/"frontend/pages/production-audit-risk-actions/actions.js").read_text()
checks={
 "Action table":"CREATE TABLE IF NOT EXISTS production_audit_risk_actions" in sql,
 "Event table":"CREATE TABLE IF NOT EXISTS production_audit_risk_action_events" in sql,
 "Local request":'require_local_request()' in api,
 "Write token":'require_write_token()' in api,
 "Snapshot ownership":'WHERE channel_id=? AND snapshot_id=?' in api,
 "Explicit confirmation":'CREATE_AUDIT_ACTION' in api and 'UPDATE_AUDIT_ACTION' in api,
 "Transactional events":'$pdo->beginTransaction()' in api and '$pdo->commit()' in api,
 "Row lock":'FOR UPDATE' in api,
 "Bounded history":'LIMIT 500' in api,
 "No auto remediation":'automatic_actions' in api,
 "Safe frontend":'textContent' in js and 'innerHTML' not in js,
 "Token header":"'X-App-Token':token" in js,
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
