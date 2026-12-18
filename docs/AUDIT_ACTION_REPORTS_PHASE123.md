# Phase 123 — Audit Action Reporting & CSV Export

The report screen uses the existing local GET-only management endpoint and the exact same filtering/SQL summary logic. Default JSON remains compatible (up to 200 rows); report preview shows 50. The new format=csv returns a bounded action CSV (1–2000 rows, default 1000) and format=summary_csv returns exact statistics for the filtered scope without depending on preview/action row limits. CSV responses include X-Report-Total, X-Report-Rows, and X-Report-Truncated. Summary rows include as-of UTC and filters. Action rows include snapshot clock, total, exported count and truncation state. Empty action export includes the header only, and totals remain in response headers.

CSV cells starting with formula operators (including after whitespace/control characters), fullwidth equivalents, or control/format characters are prefixed with an apostrophe. Long numeric identifiers are protected from spreadsheet rounding by the same prefix. CSV uses fputcsv with explicit empty escape; no raw manual notes or tokens are included, but channel/owner labels can contain sensitive local data — share exports carefully. CSV is plain UTF-8; import as UTF-8 if your spreadsheet application requires it. No emails, jobs or publishing.

Exports take a fresh snapshot using the last applied filters; the preview and export may differ if data changes. Change filters, then regenerate before exporting. All APIs remain loopback-only. No new database migration; 033–036 required.

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-action-reports/`.

## Verify
- `python scripts/tests/check_audit_action_reports.py`
- `python scripts/tests/check_audit_action_management.py`
- `php scripts/tests/check_audit_action_csv.php`
- `php -l backend/php/api/orchestrator/production_audit_action_management.php`
- On local test DB, verify filtered CSV totals and headers, capped and empty exports, statistics export, Unicode labels, formula-like labels, and rejection of non-local/POST/invalid filters. Open CSV in a spreadsheet and verify labels remain literal.
