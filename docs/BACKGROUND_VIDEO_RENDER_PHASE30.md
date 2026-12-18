# Phase 30 — Opt-in background video rendering

Requires existing migrations 006 and 015; no new migration. Pull main, keep Apache, MySQL, FastAPI, Windows TTS and FFmpeg online. The Phase 30 worker calls the existing authenticated localhost `media_run.php` endpoint, which atomically claims one media job in `approved` status and renders it. Only jobs explicitly approved through the existing media approval workflow qualify.

Run `scripts/windows/run-video-render-worker.ps1` manually first. To opt into unattended rendering, execute `scripts/windows/install-video-render-worker.ps1` in PowerShell with sufficient Task Scheduler permissions. Every 20 minutes the worker attempts one approved job, using a local file lock to avoid overlapping scheduled runs. Heartbeats are written to `production_worker_heartbeats` and shown on the Production Manager.

**Safety:** no auto-approval or publishing; channel pause from Phase 29 now also prevents **new media render claims** for paused channels. Running renders are not interrupted. Unassigned projects remain eligible. Existing manual `media_run.php` uses the same pause check.

If a process is killed during rendering, a job can remain `running`. Investigate before any manual recovery. Rendering may exceed Windows scheduled task time limits; adjust only after measuring workload. End-to-end Windows validation pending.
