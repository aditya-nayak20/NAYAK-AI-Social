# Phase 67 — Integrated Local Audit

Run on the Windows XAMPP machine after `git pull origin main`:

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1
```

The new read-only audit combines `audit-code.ps1` (PHP lint, Python AST syntax, JavaScript syntax, migration file count) with GET-only checks of FastAPI health and local PHP diagnostics, worker health, pipeline monitor, and recovery. It writes `audit-results.json` at the project root, with pass/fail details and exits nonzero on failure. Override `-BaseUrl` only with a localhost HTTP address, or `-OutputPath` for a custom report path.

This is a **diagnostic**, not a full end-to-end test. It does not start Windows services, install dependencies, run migrations, call OpenRouter, render media, or publish anything. API checks require Apache, MySQL, FastAPI, existing migrations, and appropriate local configuration. The report may include local configuration/error text; review before sharing publicly. The checker has not been executed on the user's Windows computer.

If it reports errors, share the failed check names and sanitized details so actual bugs can be fixed rather than assuming success.
