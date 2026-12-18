# Phase 11 — Manual agent handoff

The orchestrator now supports three deterministic draft-producing stages:
1. `planner` creates an outline and queues a `script` task.
2. `script` creates an explicitly incomplete, fact-check-required script template and queues `seo`.
3. `seo` creates a suggested title and description; the chain stops for review.

Each **Run Next Task** click executes only one queued task. Task results and events are stored in MySQL. View a task's result via `GET backend/php/api/orchestrator/details.php?id=123` (loopback-only).

No OpenRouter calls, voice synthesis, editing, automated background worker, automatic retry, approvals or uploading occur in this phase. The drafts are placeholders, not publishable factual scripts. Do not run the endpoint from a public server. This phase uses the existing migration 005; no new migration is required.

A later phase should introduce explicit review approval **before** downstream handoff, AI provider calls with limits, idempotent jobs, stuck-task recovery and a proper worker.
