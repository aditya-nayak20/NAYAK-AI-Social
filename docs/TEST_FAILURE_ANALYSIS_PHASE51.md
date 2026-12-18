# Phase 51 — Read-only Test Failure Analysis

The localhost-only GET endpoint `backend/php/api/orchestrator/test_failure_analysis.php` inspects up to 50 latest `failed` and `incomplete` records from `pipeline_test_runs` (migration 021). It looks up recorded Planner, Script and SEO task IDs and returns task statuses, a heuristic category and a suggested next manual diagnostic step. It does not expose raw error messages, tokens or logs.

The Pipeline Monitor now shows a **Test Failure Analysis** section with an explicit refresh button. The system does **not** determine definitive root causes: OpenRouter quota, model issues, network faults, PHP exceptions and task interruptions require examination of local logs. A recorded `passed` result is not proof of publication readiness.

No database migration, task mutation, auto-retry, AI generation, rendering or publishing. Windows integration testing remains pending.
