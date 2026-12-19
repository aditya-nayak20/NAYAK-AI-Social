# Phase 125 — Intelligent Audit Action Recommendations

Local GET-only, deterministic rule engine. Optional channel_id and sample_limit (1–25, default 10). One repeatable-read snapshot. Pending statuses only. Six independent signals: overdue, urgent, escalated, due soon, unassigned, unscheduled. Exact per-rule counts, capped examples, explicit truncation. Categories overlap and must not be summed as distinct actions. Due states match Phase 121, based on explicit UTC clock. Recommendations are advisory only and link to existing manual channel editors (not individual action editors).

Workload concentration is raised if at least two assigned responsibility-label groups exist, the largest has at least five pending actions, and it accounts for at least half of assigned pending actions. The thresholds are heuristic; label identity, capacity and agent availability are not verified. Across channels identical labels group together. Up to ten largest groups are returned with exact assigned counts/group total. No model calls, job execution, writes, auto-reassignment, notifications or publishing. No new migration; requires 033–036.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-recommendations/`.

## Verify
- `python scripts/tests/check_audit_action_recommendations.py`
- `php -l backend/php/api/orchestrator/production_audit_action_recommendations.php`
- With local test data: pending and terminal exclusion, exact deadline boundaries, overlapping rules, absent metadata defaults, channel scoping, capped samples, concentration threshold, empty scope, invalid input and non-local/POST rejection.
