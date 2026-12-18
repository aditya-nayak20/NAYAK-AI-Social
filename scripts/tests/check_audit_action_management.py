"""Static safeguards and SQLite fixture with adapted MySQL timestamp function."""
from pathlib import Path
from datetime import datetime
import re
import sqlite3
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_management.php").read_text()
ui=(root/"frontend/pages/production-audit-action-management/management.js").read_text()
html=(root/"frontend/pages/production-audit-action-management/index.html").read_text()
assert "require_method('GET');require_local_request()" in api
assert all(x not in api for x in ("INSERT INTO","UPDATE ","DELETE FROM"))
assert "LEFT JOIN production_audit_action_priority" in api
assert "LEFT JOIN production_audit_action_assignments" in api
assert "LEFT JOIN production_audit_action_deadlines" in api
assert "list_truncated" in api and "'read_only'=>true" in api and "pending_escalated" in api
assert "textContent" in ui and "innerHTML" not in ui and "AbortController" in ui
assert 'src="management.js"' in html and 'href="management.css"' in html
db=sqlite3.connect(":memory:")
db.create_function("fixture_seconds",2,lambda start,end:(datetime.fromisoformat(end)-datetime.fromisoformat(start)).total_seconds() if end else None)
db.executescript("""CREATE TABLE channels(id INTEGER PRIMARY KEY,name TEXT);
CREATE TABLE production_audit_risk_actions(id INTEGER PRIMARY KEY,channel_id INTEGER,status TEXT,recommendation_code TEXT,created_at TEXT,updated_at TEXT);
CREATE TABLE production_audit_action_priority(action_id INTEGER PRIMARY KEY,priority TEXT,escalated INTEGER);
CREATE TABLE production_audit_action_assignments(action_id INTEGER PRIMARY KEY,owner_type TEXT,owner_label TEXT);
CREATE TABLE production_audit_action_deadlines(action_id INTEGER PRIMARY KEY,due_at TEXT,reminder_hours INTEGER);
INSERT INTO channels VALUES(1,'A'),(2,'B');
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','x','2026-01-01','2026-01-01'),(2,1,'open','x','2026-01-02','2026-01-02'),(3,1,'in_progress','x','2026-01-03','2026-01-03'),(4,1,'completed','x','2026-01-01','2026-01-01'),(5,2,'open','x','2026-01-01','2026-01-01');
INSERT INTO production_audit_action_priority VALUES(2,'urgent',1),(4,'urgent',1);
INSERT INTO production_audit_action_assignments VALUES(2,'team','Reviewer'),(3,'agent','seo');
INSERT INTO production_audit_action_deadlines VALUES(2,'2026-12-18 12:00:00',24),(3,'2026-12-19 12:00:00',24),(4,'2026-12-17 12:00:00',24);""")
base=re.search(r'\$base="(SELECT.*?)";',api,re.S).group(1).replace("TIMESTAMPDIFF(SECOND,?,d.due_at)","fixture_seconds(?,d.due_at)")
order=re.search(r'\$order="( ORDER BY.*?)";',api,re.S).group(1)
clock=("2026-12-18 12:00:00",)*2
scope=" FROM ("+base+") x"
rows=db.execute("SELECT *"+scope+order+"10",clock).fetchall()
assert [r[0] for r in rows]==[2,3,1,5,4]
assert rows[2][7:11]==("normal",0,"unassigned","")
assert rows[0][-1]=="overdue" and rows[1][-1]=="due_soon" and rows[-1][-1]=="closed"
filtered=" FROM ("+base+" AND a.channel_id=? AND a.status IN ('open','in_progress')) x WHERE priority=? AND owner_type=? AND deadline_state=? AND escalated=?"
params=clock+(1,"urgent","team","overdue",1)
count=db.execute("SELECT COUNT(*)"+filtered,params).fetchone()[0]
assert count==1 and db.execute("SELECT id"+filtered+order+"50",params).fetchone()[0]==2
groups=db.execute("SELECT status,priority,owner_type,deadline_state,escalated,COUNT(*)"+scope+" GROUP BY status,priority,owner_type,deadline_state,escalated",clock).fetchall()
assert sum(r[-1] for r in groups)==5
assert sum(r[-1] for r in groups if r[4] and r[0] in ("open","in_progress"))==1
assert len(db.execute("SELECT *"+scope+order+"2",clock).fetchall())==2
print("[PASS] Static safeguards, join defaults, filtered counts, ordering, deadline boundaries and limit.")
