# Phase 79 — Per-Channel Agent Performance Dashboard

Added localhost-only read-only GET `backend/php/api/orchestrator/agent_performance.php?days=30` with optional `channel_id`. Reports Planner/Script/SEO task counts grouped by channel, including queued, running, failed, awaiting review and other. The terminal draft success percentage is `awaiting_review / (awaiting_review + failed)` and does **not** mean a human approved the content or that it was published. Average `created_at` → `updated_at` elapsed seconds for awaiting-review tasks includes queue wait and is **not** actual model latency.

Frontend: `frontend/pages/pipeline-monitor/` → **AI Agent Performance**, with 7/30/90 day selector and existing channel filter. Uses textContent for server-supplied values. No migration, task execution, API key access, uploads or publishing.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
E:\xampp\php\php.exe -l backend\php\api\orchestrator\agent_performance.php
```

Apache and MySQL must be running for the dashboard. Real Windows/browser tests have not been performed.
