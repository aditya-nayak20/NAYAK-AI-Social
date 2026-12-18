"""Static contract and SQL sorting/default fixture (not live MySQL)."""
from pathlib import Path
import re
import sqlite3

root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_priority.php").read_text()
sql=(root/"database/migrations/034_audit_action_priority.sql").read_text()
ui=(root/"frontend/pages/production-audit-action-priority/priority.js").read_text()
html=(root/"frontend/pages/production-audit-action-priority/index.html").read_text()
assert "require_local_request();" in api and "require_method('POST');require_write_token()" in api
assert "FOR UPDATE" in api and "expected_revision" in api and "Classification changed" in api
assert "Only pending actions can be classified" in api and "Classification unchanged" in api
assert "UPDATE_AUDIT_PRIORITY" in api and "is_bool($escalated)" in api
assert "INSERT INTO production_audit_action_priority_events" in api and "$pdo->commit()" in api
assert "UPDATE production_audit_risk_actions" not in api and "DELETE FROM" not in api
assert "UNIQUE KEY uq_action_priority_revision" in sql and sql.count("ENGINE=InnoDB")==2
assert "textContent" in ui and "innerHTML" not in ui and "X-App-Token" in ui and 'src="priority.js"' in html
db=sqlite3.connect(":memory:")
db.executescript("""CREATE TABLE production_audit_risk_actions(id INTEGER,channel_id INTEGER,status TEXT,recommendation_code TEXT,created_at TEXT);
CREATE TABLE production_audit_action_priority(action_id INTEGER,priority TEXT,escalated INTEGER,revision INTEGER,updated_at TEXT);
INSERT INTO production_audit_risk_actions VALUES(1,1,'open','x','2026-01-01'),(2,1,'open','x','2026-01-02'),(3,1,'in_progress','x','2026-01-03'),(4,1,'completed','x','2026-01-01'),(5,2,'open','x','2026-01-01');
INSERT INTO production_audit_action_priority VALUES(2,'urgent',0,1,'2026-01-02'),(3,'low',1,1,'2026-01-03'),(4,'urgent',1,1,'2026-01-01');""")
select=re.search(r'\$sql="(SELECT.*?)";',api,re.S).group(1)
order=re.search(r'\$sql\.="( ORDER BY.*?)"\.\(\$limit\+1\);',api,re.S).group(1)
rows=db.execute(select+order+"10",(1,)).fetchall()
assert [r[0] for r in rows]==[3,2,1,4]
assert rows[2][4:7]==("normal",0,0)
pending=db.execute(select+" AND a.status IN ('open','in_progress')"+order+"10",(1,)).fetchall()
assert [r[0] for r in pending]==[3,2,1]
print("[PASS] Static safeguards, default classification, channel scope, priority sorting and pending exclusion.")
