# Integration Audit — Phase 80–97 (read-only)

This audit adds `scripts/tests/audit_phase80_97.py` to the existing Windows `scripts/windows/audit-integration.ps1` workflow. It inventories the queue, idempotency, worker fencing, activity, reliability, channel health, recommendations and history modules, and verifies expected files and structural code markers. The audit prints JSON with pass/fail details.

**Important:** This is a structural inventory, not proof that a feature works. The GitHub connector was used to inspect source files and commit the audit. The assistant has **not run** the audit on the user's Windows PC, nor tested MySQL migration compatibility, FastAPI, FFmpeg, real workers or YouTube OAuth/uploads. A missing marker can be a false positive if code is refactored; a passing marker does not prove runtime correctness.

## Run on Windows

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/audit_phase80_97.py
powershell -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1
```

The second command writes `audit-results.json` in the project root and also checks localhost services and schema. The static inventory itself does not execute migrations or enqueue work.

## Next manual validation priorities

1. Back up the database; verify applied migrations 023–030 and FK column compatibility.
2. Run PHP lint and JavaScript syntax checks, then inspect `audit-results.json`.
3. Run controlled localhost MySQL/FastAPI end-to-end draft generation tests with no publishing.
4. Inspect queue lock ordering, worker concurrency and task idempotency under controlled tests.
5. Test FFmpeg rendering and manually approved private upload only after content originality and policy review.

No unattended publishing is authorized by this audit.
