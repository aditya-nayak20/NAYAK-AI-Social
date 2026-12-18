"""Phase 98 static regression checks for read-only health trends."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
service=(r/"backend/php/services/channel_health_trend.php").read_text()
api=(r/"backend/php/api/orchestrator/channel_health_trends.php").read_text()
js=(r/"frontend/pages/pipeline-monitor/channel-health-trends.js").read_text()
html=(r/"frontend/pages/pipeline-monitor/index.html").read_text()
checks={
 "Requires two scored snapshots":"count($valid)<2" in service,
 "Improvement threshold":"$delta>=5" in service,
 "Decline threshold":"$delta<=-5" in service,
 "Read-only localhost API":"require_method('GET');require_local_request()" in api,
 "Window matching":"h.window_days=?" in api,
 "Stable deterministic ordering":"h.snapshot_at DESC,h.id DESC" in api,
 "No snapshot insert":"INSERT INTO" not in api,
 "No task changes":"UPDATE orchestrator_tasks" not in api,
 "Dashboard linked":'src="channel-health-trends.js"' in html,
 "Safe DOM text":"title.textContent=" in js,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
