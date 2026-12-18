"""Static safeguards and SQL fixture (MySQL TIMESTAMPDIFF adapted for SQLite)."""
from pathlib import Path
from datetime import datetime
import re
import sqlite3
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_analytics.php").read_text()
ui=(root/"frontend/pages/production-audit-action-analytics/analytics.js").read_text()
html=(root/"frontend/pages/production-audit-action-analytics/index.html").read_text()
assert "require_method('GET');require_local_request()" in api and "$days>90" in api
assert "LIMIT 101" in api and "workload_truncated" in api
assert "net_pending_flow" in api and "reopened_events" in api
assert "UTC_TIMESTAMP() AS utc_now,CURRENT_TIMESTAMP() AS db_now" in api
assert "not verified historical on-time completion" in api
assert all(x not in api for x in ("INSERT INTO","UPDATE ","DELETE FROM"))
assert "textContent" in ui and "innerHTML" not in ui and 'src="analytics.js"' in html
db=sqlite3.connect(":memory:")
db.create_function("fixture_seconds",2,lambda start,end:(datetime.fromisoformat(end)-datetime.fromisoformat(start)).total_seconds() if end else None)
db.executescript("""CREATE TABLE production_audit_risk_actions(id INTEGER PRIMARY KEY,channel_id INTEGER,status TEXT,created_at TEXT);
CREATE TABLE production_audit_action_deadlines(action_id INTEGER PRIMARY KEY,due_at TEXT,reminder_hours INTEGER);
CREATE TABLE production_audit_action_assignments(action_id INTEGER PRIMARY KEY,owner_type TEXT,owner_label TEXT);
CREATE TABLE production_audit_risk_action_events(action_id INTEGER,previous_status TEXT,new_status TEXT,recorded_at TEXT);
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','2026-12-17 00:00:00'),(2,1,'in_progress','2026-12-18 00:00:00'),(3,1,'completed','2026-12-17 00:00:00'),(4,2,'open','2026-12-18 00:00:00'),(5,1,'dismissed','2026-12-17 00:00:00');
INSERT INTO production_audit_action_deadlines VALUES(1,'2026-12-18 12:00:00',24),(2,'2026-12-19 12:00:00',24),(3,'2026-12-17 00:00:00',24);
INSERT INTO production_audit_action_assignments VALUES(2,'agent','seo');
INSERT INTO production_audit_risk_action_events VALUES(1,NULL,'open','2026-12-17 00:00:00'),(1,'open','completed','2026-12-18 01:00:00'),(1,'completed','open','2026-12-18 02:00:00'),(2,NULL,'open','2026-12-18 00:00:00'),(2,'open','in_progress','2026-12-18 01:00:00'),(3,'open','completed','2026-12-18 03:00:00'),(4,NULL,'open','2026-12-18 00:00:00'),(5,'open','dismissed','2026-12-18 02:00:00');""")
def extract(name):
    return re.search(r'\$'+name+'="(.*?)";',api,re.S).group(1)
now="2026-12-18 12:00:00"
status=extract("statusSql").replace("TIMESTAMPDIFF(SECOND,?,d.due_at)","fixture_seconds(?,d.due_at)")
groups=db.execute(status+" AND a.channel_id=? GROUP BY a.status,deadline_state",(now,now,1)).fetchall()
assert set(groups)=={("open","overdue",1),("in_progress","due_soon",1),("completed","overdue",1),("dismissed","unscheduled",1)}
work=extract("workSql")
rows=db.execute(work+" AND a.channel_id=? GROUP BY COALESCE(s.owner_type,'unassigned'),COALESCE(s.owner_label,'')",(now,1)).fetchall()
assert set(rows)=={("unassigned","",1,0,1),("agent","seo",1,1,0)}
flow=extract("flowSql")
row=db.execute(flow+" AND a.channel_id=? GROUP BY DATE(e.recorded_at)",("2026-12-18 00:00:00",now,1)).fetchone()
assert row==("2026-12-18",2,3,1,2,1)
assert db.execute(flow+" AND a.channel_id=? GROUP BY DATE(e.recorded_at)",("2026-12-18 00:00:00",now,99)).fetchall()==[]
print("[PASS] Current deadline boundaries, workload scope, recorded pending entry/exit, reopened/completed/dismissed events and empty scope.")
