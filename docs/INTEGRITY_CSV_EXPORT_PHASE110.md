# Phase 110 — Review Audit Integrity CSV Export

The Phase 109 integrity dashboard now offers **Export last scan as CSV**. It remains disabled until a successful read-only scan. The browser serializes the exact last successful scan into a UTF-8 BOM CSV file, including the filter, per-stage scan limit, counts, issue rows and diagnostic caveats. A new scan clears the previous report so stale results cannot be accidentally exported. No server-side report files or database writes are created.

The export quotes all CSV cells and prefixes potential spreadsheet formulas (including whitespace/control-prefixed =, +, -, @) with a single quote. This mitigates common CSV formula injection; opening CSV in external spreadsheet programs still warrants care. Browser download permissions may affect delivery. The report is bounded and **not an exhaustive integrity certification**. Phase 108 migration is required for the underlying scan.

No SQL migration for Phase 110. Static checks and live browser download testing have not been executed here.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_integrity_csv_export.py
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/review-audit-integrity/`, run a scan, then click **Export last scan as CSV**.
