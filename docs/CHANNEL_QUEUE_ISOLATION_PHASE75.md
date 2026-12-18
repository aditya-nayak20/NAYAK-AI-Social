# Phase 75 — Multi-Channel Task Claim Isolation

**Confirmed source bug:** `backend/php/api/orchestrator/run_once.php` previously selected the oldest queued task without checking the project's channel pause/enable status. The worker could therefore claim a queued task belonging to a paused channel.

**Fix:** The queue claim now joins projects, channels, and `channel_production_controls`; it selects queued tasks only when their project has no channel or its channel is enabled and not paused. This prevents paused/disabled channels from blocking active channel tasks. Channel AI profile fallback also uses null-safe array access. No automatic publishing was enabled.

Added `scripts/tests/check_channel_queue_isolation.py` as a static regression guard, integrated into `scripts/windows/audit-integration.ps1`.

Run after `git pull origin main`:

```powershell
python scripts/tests/check_channel_queue_isolation.py
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1
```

**Limitations:** This test verifies source structure only. It does not prove concurrent transaction isolation, multi-worker fairness, or live MySQL behavior. A task already running when a channel is paused is not forcibly cancelled. Tasks without an assigned channel remain eligible for compatibility. Actual Windows/MySQL testing is pending.
