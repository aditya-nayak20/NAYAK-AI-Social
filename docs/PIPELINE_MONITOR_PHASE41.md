# Phase 41 — Multi-Agent Pipeline Monitor

Open `frontend/pages/pipeline-monitor/` to see channel-wise and approved-idea project pipeline status. The dashboard is read-only: Planner, Script, SEO task state, attempts, quality-review status and heuristic score. Filter by channel and refresh manually. Status is a snapshot, not a streaming event feed.

API: `backend/php/api/orchestrator/pipeline_monitor.php` GET, localhost only, optional `channel_id`. It reads `channel_strategy_pipeline_runs`, `orchestrator_tasks`, `orchestrator_quality_reviews` and channel pause controls. Requires previous migrations through 020. No new migration for Phase 41.

Only projects started through the approved-idea pipeline are included. Quality scores are heuristic and do not certify factual accuracy. This monitor cannot approve, retry, generate media, upload, or publish. Windows integration testing pending.
