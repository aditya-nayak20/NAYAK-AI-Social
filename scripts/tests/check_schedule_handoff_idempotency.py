"""Phase 87 static checks: scheduled slot and agent handoff idempotency."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
sql=(root/"database/migrations/026_task_handoffs.sql").read_text(encoding="utf-8")
schedule=(root/"database/migrations/008_content_schedules.sql").read_text(encoding="utf-8")
agent=(root/"backend/php/api/orchestrator/run_once.php").read_text(encoding="utf-8")
api=(root/"backend/php/api/orchestrator/schedule_tick.php").read_text(encoding="utf-8")
worker=(root/"backend/php/cli/schedule_worker.php").read_text(encoding="utf-8")
checks={
 "Unique source handoff": "source_task_id BIGINT UNSIGNED NOT NULL PRIMARY KEY" in sql,
 "Unique child handoff": "child_task_id BIGINT UNSIGNED NOT NULL UNIQUE" in sql,
 "Handoff lookup before capacity": agent.index("SELECT child_task_id,child_agent FROM orchestrator_task_handoffs")<agent.index("assert_channel_queue_capacity("),
 "Handoff receipt before completion commit": agent.index("INSERT INTO orchestrator_task_handoffs")<agent.index("$pdo->commit();",agent.index("INSERT INTO orchestrator_task_handoffs")),
 "Existing schedule unique slot": "UNIQUE KEY uniq_schedule_slot(schedule_id,slot_at)" in schedule,
 "Schedule API replay check": "SELECT task_id FROM schedule_dispatches WHERE schedule_id=? AND slot_at=?" in api,
 "Windows schedule worker replay check": "SELECT task_id FROM schedule_dispatches WHERE schedule_id=? AND slot_at=?" in worker,
 "No upload in new migration": "youtube" not in sql.lower(),
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
