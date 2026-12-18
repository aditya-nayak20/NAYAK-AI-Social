# Phase 10 — Review-first local task queue

Import `database/migrations/005_agent_orchestrator.sql` into the `nayak_ai_social` database. Set `APP_WRITE_TOKEN` in local `config/.env` (24+ characters). Start Apache and MySQL in XAMPP.

Open `http://localhost/NAYAK_AI_Social/frontend/pages/orchestrator/`.

Create a draft project first, then queue a planner task. Click **Run Next Task (Manual)** to process one job. The planner creates a deterministic stage plan and moves the task to `awaiting_review`. It does not call OpenRouter, generate video or upload anything. Events are stored in `orchestrator_events`.

This is a minimal orchestration foundation, **not** a full multi-agent worker. Only the planner task type is supported. No background worker, automatic retries, channel scheduling, agent handoffs or automatic publishing yet. Failed or interrupted tasks require manual investigation; a process crash can leave a task in `running` state. Do not expose local APIs to the public network.
