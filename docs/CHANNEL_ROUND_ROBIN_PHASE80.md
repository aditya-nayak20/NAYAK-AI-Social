# Phase 80 — Multi-Channel Round-Robin Task Dispatch

Added `database/migrations/023_channel_round_robin.sql` and updated `backend/php/api/orchestrator/run_once.php`. A single InnoDB cursor row is locked with `SELECT ... FOR UPDATE` before choosing a queued task. The selection starts with the next eligible channel ID after the last dispatched channel and wraps around, picking that channel's oldest eligible queued task. The selected task and cursor are updated in the same transaction. This is **channel round-robin**, not a parallel worker pool, guaranteed fairness under arbitrary load, or a GPU scheduler. A slow AI call can still occupy a worker. Unassigned projects are treated as channel 0 for compatibility.

**Required migration before running any AI agent workers:**

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\023_channel_round_robin.sql
python scripts/tests/check_channel_round_robin.py
```

If your MySQL root user has no password, adjust the MySQL command for your local configuration. The SQL migration uses the `nayak_ai_social` database. Back up the database and stop scheduled agent workers before applying the migration; otherwise `run_once.php` will fail until the cursor table exists. Resume workers after verifying the migration. No auto publishing is enabled.

Static checks do not establish live MySQL transaction correctness or Windows concurrent worker behavior. Live tests are pending.
