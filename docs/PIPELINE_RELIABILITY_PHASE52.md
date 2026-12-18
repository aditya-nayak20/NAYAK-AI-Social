# Phase 52 — AI Pipeline Reliability Dashboard

A read-only localhost endpoint `backend/php/api/orchestrator/pipeline_reliability.php?days=30` provides:
- Reported pass/fail/incomplete counts and pass rate from `pipeline_test_runs`.
- Daily grouped result counts for a 1–90-day window.
- Planner, Script and SEO task status counts across **all** orchestrator projects (not just test runs).

The Pipeline Monitor adds a refreshable 7/30/90-day reliability panel. Zero recorded tests yields a null pass rate rather than an invented 100%. The metric reflects recorded observations, not independently verified outcomes or publishing readiness.

Prerequisite: migration `021_pipeline_test_runs.sql` from Phase 49 and existing orchestrator tables. No new migration. No agent execution, retries, rendering, uploads or publishing. Windows live validation pending.
