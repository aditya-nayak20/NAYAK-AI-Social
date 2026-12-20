# Phase 128 — Editorial handoff tracking

Open Editorial Planning > Handoff Tracker; enter the local API token and load the latest 100 editorial plans. Each plan displays the linked Planner, Script and SEO task IDs, current statuses and last-updated timestamps. Search by original topic or project; filter editorial state or integrity warnings.

The read-only query uses migration 127 editorial plans and migration 026 explicit handoff rows. It does not infer a handoff merely from another task in the same project. Tasks linked across projects or with unexpected agents are withheld and flagged; an absent downstream handoff may simply mean that production has not advanced. A task state is not a publishing readiness decision.

No new migration, AI provider call, worker operation, retry, upload or publishing change. This is a bounded point-in-time operational view, not a complete audit or a tamper-proof integrity check. Later media and publishing stages are not traced here.

Offline tests: python scripts/tests/check_editorial_handoffs.py and node --check frontend/pages/editorial-handoffs/handoffs.js. On Windows run PHP lint and verify real MySQL joins after applying migrations 026 and 127. Use a test project; compare IDs/statuses with production queue, verify missing links and wrong-project references are not displayed, and verify an invalid token receives 403. No actual provider calls needed.
