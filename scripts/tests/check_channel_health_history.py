"""Phase 97 static checks for manual channel health snapshots."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
schema=(r/"database/migrations/030_channel_health_history.sql").read_text()
service=(r/"backend/php/services/channel_health_snapshot.php").read_text()
api=(r/"backend/php/api/orchestrator/channel_health_history.php").read_text()
existing=(r/"backend/php/api/orchestrator/channel_production_health.php").read_text()
js=(r/"frontend/pages/pipeline-monitor/channel-health-history.js").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "History table": "CREATE TABLE IF NOT EXISTS channel_health_history" in schema,
 "Snapshot uniqueness": "UNIQUE KEY uniq_health_snapshot_channel" in schema,
 "Shared calculation": "function calculate_channel_health_snapshot" in service and "calculate_channel_health_snapshot($pdo,$days)" in existing,
 "Local access": "require_local_request()" in api,
 "Write token required": "require_method('POST');require_write_token()" in api,
 "Explicit confirmation": "RECORD_CHANNEL_HEALTH_SNAPSHOT" in api,
 "Transactional insert": "$pdo->beginTransaction()" in api and "$pdo->commit()" in api,
 "No task mutation": "UPDATE orchestrator_tasks" not in api,
 "Correct token header": "'X-App-Token':token" in js,
 "Manual snapshot button": "record-channel-health-snapshot" in html,
 "UI script": 'src="channel-health-history.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
