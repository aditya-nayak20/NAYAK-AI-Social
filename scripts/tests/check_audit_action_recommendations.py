"""Static checks and SQL fixture; MySQL timestamp function adapted for SQLite."""
from pathlib import Path
from datetime import datetime
import re
import sqlite3
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_recommendations.php").read_text()
ui=(root/"frontend/pages/production-audit-action-recommendations/recommendations.js").read_text()
html=(root/"frontend/pages/production-audit-action-recommendations/index.html").read_text()
assert "require_method('GET');require_local_request()" in api and "$limit>25" in api
assert "samples_truncated" in api and "groups_truncated" in api
assert "'read_only'=>true" in api and "'no_automatic_actions'=>true" in api
assert all(x not in api for x in ("INSERT INTO","UPDATE ","DELETE FROM"))
assert "$top['pending']>=5" in api and "$top['pending']*2>=$groupStats['assigned_pending']" in api
assert "textContent" in ui and "innerHTML" not in ui and 'src="recommendations.js"' in html
db=sqlite3.connect(":memory:")
db.create_function("fixture_seconds",2,lambda start,end:(datetime.fromisoformat(end)-datetime.fromisoformat(start)).total_seconds() if end else None)
db.executescript("""CREATE TABLE channels(id INTEGER PRIMARY KEY,name TEXT);
CREATE TABLE production_audit_risk_actions(id INTEGER PRIMARY KEY,channel_id INTEGER,status TEXT,recommendation_code TEXT,created_at TEXT);
CREATE TABLE production_audit_action_priority(action_id INTEGER PRIMARY KEY,priority TEXT,escalated INTEGER);
CREATE TABLE production_audit_action_assignments(action_id INTEGER PRIMARY KEY,owner_type TEXT,owner_label TEXT);
CREATE TABLE production_audit_action_deadlines(action_id INTEGER PRIMARY KEY,due_at TEXT,reminder_hours INTEGER);
INSERT INTO channels VALUES(1,'A'),(2,'B');
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','x','2026-01-01'),(2,1,'in_progress','x','2026-01-02'),(3,1,'open','x','2026-01-03'),(4,1,'completed','x','2026-01-01'),(5,2,'open','x','2026-01-01');
INSERT INTO production_audit_action_priority VALUES(1,'urgent',1),(4,'urgent',1);
INSERT INTO production_audit_action_assignments VALUES(2,'team','Reviewer');
INSERT INTO production_audit_action_deadlines VALUES(1,'2026-12-19 12:00:00',24),(2,'2026-12-20 12:00:00',24),(4,'2026-12-18 12:00:00',24);""")
base=re.search(r'\$base="(SELECT.*?)";',api,re.S).group(1).replace("TIMESTAMPDIFF(SECOND,?,d.due_at)","fixture_seconds(?,d.due_at)")
scope=" FROM ("+base+" AND a.channel_id=?) x"
clock=("2026-12-19 12:00:00",)*2+(1,)
rules=dict(re.findall(r"'(\w+)'=>\['condition'=>\"([^\"]+)\"",api))
assert len(rules)==6
expected={"overdue":1,"urgent":1,"escalated":1,"due_soon":1,"unassigned":2,"unscheduled":1}
for code,condition in rules.items():
    assert db.execute("SELECT COUNT(*)"+scope+" WHERE "+condition,clock).fetchone()[0]==expected[code],code
assert db.execute("SELECT COUNT(*)"+scope,clock).fetchone()[0]==3
assert sum(expected.values())>3
groups=db.execute("SELECT owner_type,owner_label,COUNT(*)"+scope+" WHERE owner_type IN ('team','agent') GROUP BY owner_type,owner_label",clock).fetchall()
assert groups==[("team","Reviewer",1)]
assert db.execute("SELECT COUNT(*)"+scope,clock[:2]+(99,)).fetchone()[0]==0
print("[PASS] Pending-only rules, UTC boundary, overlaps, defaults, scoped counts and responsibility groups.")
