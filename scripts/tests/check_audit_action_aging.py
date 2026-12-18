"""Phase 118 static checks and executable age-count SQL fixture."""
from pathlib import Path
import re
import sqlite3
from datetime import datetime, timedelta

root = Path(__file__).resolve().parents[2]
api = (root / "backend/php/api/orchestrator/production_audit_action_aging.php").read_text()
js = (root / "frontend/pages/production-audit-action-aging/aging.js").read_text()
html = (root / "frontend/pages/production-audit-action-aging/index.html").read_text()
assert "require_method('GET');require_local_request()" in api
assert "a.status IN ('open','in_progress')" in api
assert "a.channel_id=?" in api and "a.status=?" in api
assert "$limit>200" in api and "$hours>720" in api
assert "list_truncated" in api and "'read_only'=>true" in api
assert all(word not in api for word in ("INSERT INTO", "UPDATE ", "DELETE FROM"))
assert "textContent" in js and "innerHTML" not in js
assert "AbortController" in js and 'src="aging.js"' in html
db = sqlite3.connect(":memory:")
db.execute("CREATE TABLE channels(id INTEGER PRIMARY KEY)")
db.execute("INSERT INTO channels VALUES (1),(2)")
db.execute("CREATE TABLE production_audit_risk_actions(channel_id INTEGER,status TEXT,created_at TEXT)")
now = datetime(2026, 12, 18, 12)
def cutoff(h):
    return (now - timedelta(hours=h)).isoformat(sep=" ")
db.executemany("INSERT INTO production_audit_risk_actions VALUES (?,?,?)", [
    (1, "open", cutoff(-1)), (1, "open", cutoff(0)),
    (1, "open", cutoff(24)), (1, "in_progress", cutoff(72)),
    (1, "in_progress", cutoff(168)), (1, "completed", cutoff(300)),
    (1, "dismissed", cutoff(300)), (2, "open", cutoff(400))
])
sql = re.search(r'\$summarySql="(.*?)";', api, re.S).group(1)
sql += " FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id WHERE a.status IN ('open','in_progress') AND a.channel_id=?"
params = [cutoff(72), cutoff(24), cutoff(24), cutoff(72), cutoff(72), cutoff(168), cutoff(168), cutoff(0), 1]
assert db.execute(sql, params).fetchone() == (5, 2, 2, 1, 1, 1, 1)
params[0] = cutoff(24)
assert db.execute(sql, params).fetchone()[1] == 3
params[-1] = 3
assert db.execute(sql, params).fetchone() == (0, 0, 0, 0, 0, 0, 0)
print("[PASS] Static checks, age boundary counts, future timestamps, terminal exclusion, threshold and empty scope.")
