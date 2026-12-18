# Phase 49 — AI Pipeline Test Results Dashboard

Import `database/migrations/021_pipeline_test_runs.sql` **after backing up your database**. The new local GET endpoint `backend/php/api/orchestrator/test_results.php` lists the 100 latest reported draft pipeline tests and summary counts. The Pipeline Monitor shows this history.

To record a test result, POST to the same localhost endpoint with the configured `X-App-Token` header and JSON like:
```json
{"confirmation":"RECORD_TEST_RESULT","result":"passed","project_id":123,"planner_task_id":10,"script_task_id":11,"seo_task_id":12,"notes":"Reviewed local test output"}
```
Allowed results: `passed`, `failed`, `incomplete`. The API records **operator-reported** outcomes and does not independently prove that agents ran. Avoid secrets in notes. It does not run tests, generate media or upload anything.

Phase 48's PowerShell test does not yet automatically submit results; report them after inspecting its output. No Windows integration tests performed here.
