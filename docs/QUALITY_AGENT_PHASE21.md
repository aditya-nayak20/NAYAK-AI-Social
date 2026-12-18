# Phase 21 — Quality Control

Import migration 009 after migration 005. Script/SEO tasks must already have status `awaiting_review`.

API: POST `orchestrator/quality.php` with `{"task_id":123}` to run deterministic heuristics. GET `orchestrator/quality.php?task_id=123` to view report. POST `orchestrator/quality_decision.php` with `{"task_id":123,"decision":"approved","confirmation":"REVIEW_QUALITY"}` (or `rejected`) to record a human decision. Writes require local X-App-Token.

Quality scans check empty/short drafts, absolute language, numerical/research claims and SEO structure. Scores are **heuristic indicators only**; they do not verify facts, identify plagiarism, assess image rights or guarantee platform compliance. A human decision does not change the original task status and **does not authorize rendering or publishing**. Scans are invoked explicitly from the dashboard, not automatically by the background worker in this phase. Runtime testing on Windows remains pending.
