"""Phase 80: static round-robin regression checks; no database or worker calls."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
php=(root/"backend/php/api/orchestrator/run_once.php").read_text(encoding="utf-8")
sql=(root/"database/migrations/023_channel_round_robin.sql").read_text(encoding="utf-8")
checks={
 "InnoDB dispatch cursor": "ENGINE=InnoDB" in sql and "orchestrator_channel_dispatch_cursor" in sql,
 "Single cursor row initialized": "VALUES(1,0)" in sql,
 "Cursor locked before claim": "last_channel_id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE" in php,
 "Cursor wrap-around selection": "COALESCE(p.channel_id,0)>?" in php and "COALESCE(p.channel_id,0) ASC,t.id ASC" in php,
 "Task row locked": "LIMIT 1 FOR UPDATE" in php,
 "Paused and disabled channels skipped": "c.enabled=1" in php and "COALESCE(pc.paused,0)=0" in php,
 "Retry cap enforced": "t.attempts<t.max_attempts" in php,
 "Claim result verified": "if($stmt->rowCount()!==1)" in php,
 "Cursor advanced in same transaction": php.index("UPDATE orchestrator_channel_dispatch_cursor SET last_channel_id=?")<php.index("$pdo->commit();",php.index("UPDATE orchestrator_channel_dispatch_cursor SET last_channel_id=?")),
 "Publishing still disabled": "'publishing_enabled'=>false" in php,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
