# Phase 69 — MySQL Integration Audit

Added `backend/php/cli/check_mysql_schema.php`, a CLI-only read-only check of PDO connectivity and 25 required database tables using `information_schema.TABLES`. It prints JSON with missing table names, and exits 1 if any are missing or 2 on connection/query error. It never applies migrations, changes data, runs AI or uploads videos. Raw database connection exceptions are intentionally not returned to avoid credential leakage.

The integrated PowerShell audit now invokes this PHP checker (using PHP on PATH or common Windows XAMPP locations). To run individually: `E:\xampp\php\php.exe backend\php\cli\check_mysql_schema.php`. To run all available checks: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\windows\audit-integration.ps1`.

This confirms table existence only, **not column correctness, migration order, foreign keys, data integrity, live AI inference, or full end-to-end functionality**. Local Windows execution is pending. A missing table should be investigated and backed up before applying any migration manually.
