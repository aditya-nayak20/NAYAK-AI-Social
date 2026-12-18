# Phase 13 — OpenRouter Script and SEO Agents

This phase adds authenticated local FastAPI endpoint `POST /api/agents/generate` and PHP-to-Python integration. Planner remains deterministic. Script and SEO agent tasks call the configured OpenRouter `:free` model.

Setup:
1. Set `APP_WRITE_TOKEN` (24+ characters), `OPENROUTER_API_KEY`, `OPENROUTER_MODEL` (must end in `:free`), and `AI_API_URL=http://127.0.0.1:8018` in local `config/.env`.
2. Start Python FastAPI bound to **127.0.0.1**, not `0.0.0.0`, and start XAMPP Apache/MySQL.
3. Import migration 005 if not already imported.
4. Open the Orchestrator dashboard, queue a task, and click **Run Next Task** separately for Planner, Script and SEO.
5. View agent results and events; verify AI claims before use.

Notes: This uses the existing manual task runner, not a background worker. Each Script or SEO task consumes one OpenRouter API call. Free model availability and quotas are not guaranteed. Agent language is Hindi for now. A failed AI request marks the task failed, with bounded manual retry. Results are drafts; no media is generated or uploaded automatically. Never expose local endpoints or commit API keys.
