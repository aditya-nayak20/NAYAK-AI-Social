"""Phase 117 static checks for read-only manual action progress."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_progress.php").read_text()
ui=(root/"frontend/pages/production-audit-action-progress/progress.js").read_text()
html=(root/"frontend/pages/production-audit-action-progress/index.html").read_text()
checks={
 "Local GET only":"require_method('GET');require_local_request()" in api,
 "Status whitelist":"'in_progress'" in api and "'dismissed'" in api,
 "Channel parameterized":'a.channel_id=?' in api,
 "Recent bounded":'$limit>200' in api,
 "Channel groups bounded":'LIMIT 800' in api,
 "Truncation disclosed":'channel_breakdown_truncated' in api,
 "Read only":"'read_only'=>true" in api,
 "No mutation":all(x not in api for x in ["INSERT INTO","UPDATE ","DELETE FROM"]),
 "Safe DOM":"textContent" in ui and "innerHTML" not in ui,
 "Page wired":'src="progress.js"' in html,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
