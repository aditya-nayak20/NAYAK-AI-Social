# Phase 78 — AI Recovery Dashboard

Enhanced existing Pipeline Monitor Error Recovery section. Each failed/running task now has an **Investigate task** button that calls the existing read-only local `task_investigation.php?task_id=...` endpoint and shows channel status, attempt counts, recent events and related task count. The existing **Retry failed task** action remains available only for eligible failed tasks and requires explicit confirmation and a fresh `APP_WRITE_TOKEN`.

Open locally with Apache/MySQL running:

`http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`

The dashboard does not automatically retry, reset running tasks, invoke AI generation, render videos or publish. Potentially stalled means a running task older than 30 minutes, not proof of failure. Data and user-provided strings are rendered with `textContent` to avoid HTML injection. Real browser/Windows testing remains pending.
