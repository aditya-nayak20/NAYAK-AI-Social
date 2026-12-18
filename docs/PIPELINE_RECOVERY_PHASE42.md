# Phase 42 — Pipeline Error Recovery

The Pipeline Monitor now has an **Error Recovery** section. The read-only recovery API lists failed/running tasks across projects, channel pause state, attempt limits and tasks whose running timestamp is over 30 minutes old. Stale running is a diagnostic flag only, not proof the worker is dead.

A manual **Retry Failed Task** action requires localhost APP_WRITE_TOKEN, an explicit confirmation and a database transaction. It only changes a failed task with remaining attempts on an unpaused channel to queued, and writes an orchestrator event. Running tasks are never force-requeued; inspect PHP/Apache logs and running Windows processes first. This phase does not execute a worker, automatically retry, render media or upload content.

No new database migration. Requires existing orchestrator tables and channel production controls. Windows end-to-end tests pending.
