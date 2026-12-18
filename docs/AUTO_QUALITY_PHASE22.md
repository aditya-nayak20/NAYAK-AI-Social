# Phase 22 — Automatic Quality Scan and Controlled Revision

Requires migrations 005, 007, 009 and new migration 010.

When the existing Planner/Script/SEO worker completes a Script or SEO draft, the orchestrator now performs the deterministic Phase 21 quality scan in the **same database transaction** as saving the result. A report is stored with `needs_review` status; warnings are advisory and not factual verification.

Human review still uses `orchestrator/quality_decision.php` with `REVIEW_QUALITY`. After a rejection, POST `orchestrator/quality_revise.php` with `{"task_id":123,"feedback":"Explain the inaccurate claim and correct it","confirmation":"REVISE_REJECTED"}` and local X-App-Token. A rejected task can create **one** revision task. The new task is queued for the same agent and includes the feedback in the AI request, but is not approved automatically. It receives its own quality scan and human review. A revision of a rejected revision is possible, so reviewers must monitor iterative usage and API quotas.

The automatic quality scan does not run for Planner tasks. Existing completed tasks are not backfilled; run their Quality Scan manually. SEO handoff from Script remains automatic as before, **even if the script later fails quality review**; generated content remains draft-only. No automated fact checking, publishing, media rendering or automatic retries. Windows runtime verification pending.
