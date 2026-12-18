# Phase 41 — Multi-Agent Pipeline Monitor

Visit `frontend/pages/pipeline-monitor/`. The page reads the local-only `backend/php/api/orchestrator/pipeline_monitor.php` endpoint, displaying channel queue counts, production pause flags and tasks grouped by approved strategy idea / draft project. Each pipeline displays Planner, Script and SEO task status, attempt counts and heuristic quality review status/score where present.

The monitor is read-only: it does not trigger agents, retries, video renders or uploads. `awaiting_review` does not mean approved. No migration required beyond phases 019 and 020. Only manually started strategy pipelines are shown, not every historical task in the system. Results are a snapshot, capped at 300 joined task rows. No Windows end-to-end tests yet.
