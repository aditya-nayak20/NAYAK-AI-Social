# Phase 20 — Windows Background AI Agent Worker

**Purpose:** Automatically process queued Planner, Script and SEO jobs, without enabling media rendering or uploads. This worker invokes the existing authenticated localhost PHP endpoint `run_once.php` and preserves its `awaiting_review` status and audit events.

## Setup

1. Pull `main`, apply previous migrations (especially 005 and 007), and configure `config/.env` with `APP_WRITE_TOKEN` (at least 24 characters), `OPENROUTER_API_KEY` and an explicitly free `OPENROUTER_MODEL` ending in `:free`.
2. Start Apache and MySQL in XAMPP. Start FastAPI on localhost port 8018.
3. Check the XAMPP PHP executable path in `scripts/windows/run-agent-worker.ps1`. The worker assumes the project Apache URL is `http://127.0.0.1/NAYAK_AI_Social/`; edit the URL in `backend/php/cli/agent_worker.php` if your local virtual host or port differs.
4. Test once: `powershell -NoProfile -File .\scripts\windows\run-agent-worker.ps1`.
5. After checking results, explicitly opt in: `powershell -NoProfile -File .\scripts\windows\install-agent-worker.ps1`.
6. Open Windows Task Scheduler, inspect `NAYAK-AI-Social-Agent-Worker`, and disable it whenever you want to stop background generation.

## Behavior and limitations

- Every invocation processes at most **3 queued tasks** and exits. The Windows task repeats every **5 minutes**.
- Uses an exclusive local file lock to prevent concurrent instances of this worker. The PHP API uses a database row lock to claim a queued task.
- Script/SEO invoke OpenRouter, subject to provider free-tier rate limits and availability.
- Failed tasks are **not automatically retried**. Inspect and manually retry via the existing Orchestrator controls.
- A crash/timeout can leave a task in `running`; recovery of stale running tasks is not automated. Check before retrying.
- Planner automatically hands off to Script; Script automatically hands off to SEO. **All generated drafts still require human review** before media production or publishing.
- No new automatic voice, video, image generation, social upload, or publication is added.
- Local Windows end-to-end verification remains pending. Installing a scheduled task is not performed by Git pull.
