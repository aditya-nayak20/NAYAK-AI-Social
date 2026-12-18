# Phase 71 — Controlled Script and SEO AI Generation Test

New `scripts/tests/test_live_text_agents.py` makes **two real AI requests** (Script and SEO) to local FastAPI only when `--live` is explicitly supplied. The local FastAPI endpoint may call OpenRouter and consume quota or incur charges depending on the configured model/account. This is deliberately **not** part of scheduled workers or the default integrated audit.

Requirements: Apache/MySQL are not needed for this direct Python-to-FastAPI test, but FastAPI must be running on `127.0.0.1:8018`, OpenRouter must be configured, and the terminal's `APP_WRITE_TOKEN` environment variable must match the FastAPI server's token. Do not print or commit secrets.

Run from repository root:
```powershell
python scripts/tests/test_live_text_agents.py
# Explicit opt-in; requires APP_WRITE_TOKEN in this shell:
python scripts/tests/test_live_text_agents.py --live
```

The test validates nonempty drafts, agent identity, review-required and publishing-disabled flags. It prints only pass/fail, model name, and sanitized error category/status; no generated text or tokens. It does not write to MySQL, queue jobs, render video, or upload. Human review is required. Real Windows/OpenRouter execution has not yet been verified.
