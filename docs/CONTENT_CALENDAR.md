# Content Calendar — review-first scheduling

This is a **planning queue**, not an automatic publishing service.

## Requirements
- Import `database/schema.sql` and `database/migrations/002_content_jobs.sql`.
- Set a random `APP_WRITE_TOKEN` (at least 24 characters) in local `config/.env`.
- Create a channel record and assign a draft project to that channel.

Open `http://localhost/NAYAK_AI_Social/frontend/pages/content-calendar/`. Choose a project, matching platform, and future date/time. The browser converts local time to UTC. Jobs are saved with `pending_review` status; no uploads run.

The queue deliberately does not contain a publisher worker. OAuth, user approvals, retries, quota controls and real publishing remain future work.
