# Phase 17 — Channel-aware Planner, Script and SEO

Requires migrations 005 and 007. Every orchestrator task resolves its project to a channel through `projects.channel_id`, then reads `channel_ai_profiles`. The Planner stores the resolved profile in its plan result; Script and SEO forward the niche, content language and editorial instructions to the local authenticated FastAPI OpenRouter endpoint.

Setup: pull main, import migration 007, save each channel's AI Settings in Channel Manager, restart FastAPI, queue a Planner task from a project and manually run each queued task.

Defaults when no profile is saved: niche General, language Hindi. The task's explicitly chosen shorts/long format remains authoritative; channel format is a saved preference but does not override a task format in this phase. Voice language and scene duration are recorded in the Planner profile, but are **not yet automatically passed to media jobs**. Rajasthani output depends on the configured model's language ability; verify it manually. AI output and editorial preferences must be reviewed; they cannot authorize uploading. No background scheduling or publishing is enabled. Windows runtime tests pending.
