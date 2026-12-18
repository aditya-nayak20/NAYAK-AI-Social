# Phase 70 — PHP/FastAPI AI Agent Bridge Checks

New `scripts/tests/check_php_fastapi_bridge.py` verifies the PHP `generate_agent_draft()` and Python `/api/agents/generate` static contract: route registration, seven request fields, draft/model/review response, token enforcement and no upload implementation in the text-agent bridge. It uses only Python standard library and makes **no requests** by default. Integrated into the Windows `audit-integration.ps1` runner.

Run offline: `python scripts/tests/check_php_fastapi_bridge.py`.

Run optional live security-negative test: `python scripts/tests/check_php_fastapi_bridge.py --live`. This calls `GET http://127.0.0.1:8018/health` and submits a **tokenless** POST to `/api/agents/generate`; it expects HTTP 401/403 and should not invoke OpenRouter because authentication is checked first. It never sends a valid token, generates content, writes to MySQL, or uploads media. Only use on a trusted local FastAPI instance.

**Limitations:** Static contract matching does not prove runtime PHP cURL, OpenRouter model quota, generation quality, or SQL data integrity. Live Windows execution is pending. Avoid placing API keys or tokens in audit logs.
