# NAYAK AI Social

Local-first AI-assisted social media production platform.

## Quick start (Windows XAMPP)

1. Import `database/schema.sql` and `database/migrations/002_content_jobs.sql` using phpMyAdmin.
2. Run `powershell -ExecutionPolicy Bypass -File .\scripts\install.ps1`.
3. Edit local `config/.env`. Set a long random `APP_WRITE_TOKEN`, OpenRouter key and an explicitly free model if AI drafts are needed.
4. Install Python requirements: `python -m pip install -r ai_engine/requirements.txt`.
5. Start FastAPI with `scripts/start.ps1`.
6. Open `http://localhost/NAYAK_AI_Social/frontend/pages/dashboard/`.

**Development only:** The PHP APIs are local-only. FastAPI planning is unauthenticated and should remain bound to loopback. Automated publishing is disabled. Do not expose the project to the internet.

Current development version: `26.12.18`. Historical snapshot: `26.12.18/`.

See [feature status](docs/FEATURE_STATUS.md).
