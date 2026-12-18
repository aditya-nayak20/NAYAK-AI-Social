# Phase 81 — Multi-Channel Scheduling Queue Dashboard

Added localhost-only read-only `backend/php/api/orchestrator/channel_queue_dashboard.php`. It reads the Phase 80 cursor (`orchestrator_channel_dispatch_cursor`), each channel's enabled/paused status and queued tasks, showing total queued, eligible queued (attempts < max_attempts), exhausted queued, and oldest eligible task ID. It predicts the next channel using the cursor and eligible channel IDs; this is a non-atomic snapshot, **not** a promise of the actual next task. Unassigned project tasks are omitted from the channel cards.

Frontend added to `frontend/pages/pipeline-monitor/` under **Multi-Channel Scheduling Queue** with a manual Refresh button. No automatic dispatch, publishing, or task changes.

Run after `git pull origin main`:

```powershell
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_queue_dashboard.php
```

**Prerequisites:** Apply migration `023_channel_round_robin.sql` from Phase 80, and start Apache/MySQL. Real Windows/browser/database tests are still pending.
