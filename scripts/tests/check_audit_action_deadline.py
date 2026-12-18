"""Static safeguards plus SQLite fixture for the deadline CASE expression.
MySQL TIMESTAMPDIFF is adapted to a fixture function; not a live MySQL test.
"""
from pathlib import Path
from datetime import datetime
import re
import sqlite3
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_deadline.php").read_text()
migration=(root/"database/migrations/036_audit_action_deadlines.sql").read_text()
ui=(root/"frontend/pages/production-audit-action-deadline/deadline.js").read_text()
html=(root/"frontend/pages/production-audit-action-deadline/index.html").read_text()
assert "require_local_request();" in api and "require_method('POST');require_write_token()" in api
assert "FOR UPDATE" in api and "expected_revision" in api and "Deadline changed" in api
assert "Only pending actions can change deadlines" in api and "Deadline unchanged" in api
assert "UPDATE_AUDIT_DEADLINE" in api and "$hours>720" in api and "UTC_TIMESTAMP()" in api
assert "createFromFormat" in api and "INSERT INTO production_audit_action_deadline_events" in api
assert "UPDATE production_audit_risk_actions" not in api and "'notifications_sent'=>false" in api
assert "UNIQUE KEY uq_audit_deadline_revision" in migration and migration.count("ENGINE=InnoDB")==2
assert "textContent" in ui and "innerHTML" not in ui and "X-App-Token" in ui and 'src="deadline.js"' in html
db=sqlite3.connect(":memory:")
db.create_function("fixture_seconds",2,lambda start,end:(datetime.fromisoformat(end)-datetime.fromisoformat(start)).total_seconds() if end else None)
db.executescript("""CREATE TABLE production_audit_risk_actions(id INTEGER,channel_id INTEGER,status TEXT,recommendation_code TEXT,created_at TEXT);
CREATE TABLE production_audit_action_deadlines(action_id INTEGER,due_at TEXT,reminder_hours INTEGER,revision INTEGER);
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','x','2026-01-01'),(2,1,'open','x','2026-01-02'),(3,1,'in_progress','x','2026-01-03'),(4,1,'open','x','2026-01-01'),(5,1,'completed','x','2026-01-01'),(6,2,'open','x','2026-01-01'),(7,1,'open','x','2026-01-01'),(8,1,'open','x','2026-01-01');
INSERT INTO production_audit_action_deadlines VALUES(2,'2026-12-18 12:00:00',24,1),(3,'2026-12-19 12:00:00',24,1),(4,'2026-12-19 12:01:00',24,1),(5,'2026-12-17 12:00:00',24,1),(6,'2026-12-17 12:00:00',24,1),(7,'2026-12-18 12:01:00',0,1),(8,'2026-12-17 12:00:00',0,1);""")
base=re.search(r'\$base="(SELECT.*?)";',api,re.S).group(1).replace("TIMESTAMPDIFF(SECOND,?,d.due_at)","fixture_seconds(?,d.due_at)")
order=re.search(r'\$order="( ORDER BY.*?)";',api,re.S).group(1)
params=("2026-12-18 12:00:00","2026-12-18 12:00:00",1)
query="SELECT * FROM ("+base+") x"
rows=db.execute(query+order+"10",params).fetchall()
assert [(r[0],r[-1]) for r in rows]==[(8,"overdue"),(2,"overdue"),(3,"due_soon"),(7,"scheduled"),(4,"scheduled"),(1,"unscheduled"),(5,"closed")]
assert [r[0] for r in db.execute(query+" WHERE deadline_state=?"+order+"10",params+("due_soon",))]==[3]
counts=dict(db.execute("SELECT deadline_state,COUNT(*) FROM ("+base+" AND a.status IN ('open','in_progress')) x GROUP BY deadline_state",params))
assert counts=={"overdue":2,"due_soon":1,"scheduled":2,"unscheduled":1}
print("[PASS] Static safeguards, due/reminder boundary, lead disabled, closed exclusion, filters and sorting.")
