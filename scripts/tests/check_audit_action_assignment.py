"""Static safeguards and SQL fixture for assignment counts/default/sorting."""
from pathlib import Path
import re
import sqlite3
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_assignment.php").read_text()
migration=(root/"database/migrations/035_audit_action_assignment.sql").read_text()
ui=(root/"frontend/pages/production-audit-action-assignment/assignment.js").read_text()
html=(root/"frontend/pages/production-audit-action-assignment/index.html").read_text()
assert "require_local_request();" in api and "require_method('POST');require_write_token()" in api
assert "FOR UPDATE" in api and "expected_revision" in api and "Assignment changed" in api
assert "Only pending actions can be assigned" in api and "Assignment unchanged" in api
assert "UPDATE_AUDIT_ASSIGNMENT" in api and "['planner','script','seo']" in api
assert "INSERT INTO production_audit_action_assignment_events" in api and "$pdo->commit()" in api
assert "UPDATE production_audit_risk_actions" not in api and "INSERT INTO orchestrator_tasks" not in api
assert "UNIQUE KEY uq_audit_assignment_revision" in migration and migration.count("ENGINE=InnoDB")==2
assert "textContent" in ui and "innerHTML" not in ui and "X-App-Token" in ui and 'src="assignment.js"' in html
db=sqlite3.connect(":memory:")
db.executescript("""CREATE TABLE production_audit_risk_actions(id INTEGER,channel_id INTEGER,status TEXT,recommendation_code TEXT,created_at TEXT);
CREATE TABLE production_audit_action_assignments(action_id INTEGER,owner_type TEXT,owner_label TEXT,revision INTEGER,updated_at TEXT);
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','x','2026-01-01'),(2,1,'open','x','2026-01-02'),(3,1,'in_progress','x','2026-01-03'),(4,1,'completed','x','2026-01-01'),(5,2,'open','x','2026-01-01');
INSERT INTO production_audit_action_assignments VALUES(1,'team','Reviewer A',1,'2026-01-02'),(3,'agent','seo',1,'2026-01-03'),(4,'agent','planner',1,'2026-01-01');""")
base=re.search(r'\$base="( FROM.*?)";',api,re.S).group(1)
select=re.search(r'\$sql="(SELECT.*?)";',api,re.S).group(1)
order=re.search(r'\$order="( ORDER BY.*?)";',api,re.S).group(1)
rows=db.execute(select+base+order+"10",(1,)).fetchall()
assert [r[0] for r in rows]==[2,1,3,4]
assert rows[0][4:7]==("unassigned","",0)
pending=base+" AND a.status IN ('open','in_progress')"
assert [r[0] for r in db.execute(select+pending+order+"10",(1,))]==[2,1,3]
assert [r[0] for r in db.execute(select+pending+" AND COALESCE(s.owner_type,'unassigned')=?"+order+"10",(1,"agent"))]==[3]
counts=dict(db.execute("SELECT COALESCE(s.owner_type,'unassigned'),COUNT(*)"+pending+" GROUP BY COALESCE(s.owner_type,'unassigned')",(1,)))
assert counts=={"unassigned":1,"agent":1,"team":1}
print("[PASS] Static safeguards, assignment defaults, scoped counts, filters and sorting.")
