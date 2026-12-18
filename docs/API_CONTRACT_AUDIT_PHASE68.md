# Phase 68 — Frontend/PHP API Contract Audit

Added `scripts/tests/check_api_contracts.py`, an offline Python standard-library regression checker for nine approval and production actions: media approval, selected rendering, scene planning, script-to-media staging, scene review, scene image queue, scene image approval, final video review and private YouTube metadata preparation. It checks both client and server files for confirmation tokens, expected field names, and PHP `require_write_token()` gates. Integrated into `scripts/windows/audit-integration.ps1`.

Run on Windows: `python scripts/tests/check_api_contracts.py` or `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1`.

This is **static text matching only**: it does not verify runtime request serialization, actual authentication behavior, SQL migrations, media output, or publishing. No network calls, database writes or uploads are made by this contract checker. Windows execution remains unverified; investigate any failures before treating the project as complete.
