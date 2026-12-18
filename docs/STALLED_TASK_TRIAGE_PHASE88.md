# Phase 88 — Stalled AI Task Investigation & Human Triage

New migration `database/migrations/027_stalled_task_triage.sql` stores one triage decision and notes per orchestrator task. Decisions: `investigating`, `external_effects_checked`, `do_not_retry`. The localhost-only GET / authenticated POST endpoint `backend/php/api/orchestrator/stalled_task_triage.php` lists up to 100 `running` tasks older than 30 minutes and saves explicit operator decisions with 10–1000 character notes. The Pipeline Monitor has a new human triage section.

**No automatic recovery or task reset.** A stale timestamp is not proof that a worker crashed: OpenRouter calls, network requests, and other external effects may still be in progress. Check worker processes, HTTP requests, provider logs, and task events before any recovery. The `external_effects_checked` flag is an operator assertion, not proof. The API does not update orchestrator task status, increment attempts, retry a task, or publish a video. An operator must investigate and use separate controlled recovery procedures; currently the existing retry APIs only accept `failed`, not `running`, tasks.

**Rollout:** Stop relevant workers, back up MySQL, pull code, apply migration 027, run offline static check and PHP lint, restart workers. Previous orchestrator migrations required.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p < database\migrations\027_stalled_task_triage.sql"
python scripts/tests/check_stalled_task_triage.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\stalled_task_triage.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. This phase has not been live-tested on Windows/MySQL. Public publishing remains manually controlled.
