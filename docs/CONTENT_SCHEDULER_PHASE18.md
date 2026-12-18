# Phase 18 — Channel content schedules

Import migration 008 after migrations 005 and 007. Create a schedule with a project, topic, format, UTC first-run time and interval (1–720 hours). Schedules start **disabled**.

API (local PHP): `GET/POST orchestrator/schedules.php`, `POST orchestrator/schedule_toggle.php` with `{"schedule_id":1,"enabled":true}`, and `POST orchestrator/schedule_tick.php` with `{}`. Write requests require the local `X-App-Token`.

A manual tick creates at most one queued Planner task for one due enabled schedule, writes a unique dispatch record, and advances the schedule. A transaction and row lock protect against duplicate dispatches. No cron or unattended scheduler is installed in this phase; run ticks explicitly. Tick does not execute AI agents, render videos or upload. Late slots are caught up one at a time, so old enabled schedules can create a backlog. Disable or adjust stale schedules before repeated ticks. Windows runtime testing pending.
