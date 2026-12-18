# Phase 112 — Channel Audit Health History

Migration: `database/migrations/032_production_audit_health_history.sql`. API: `backend/php/api/orchestrator/production_audit_health_history.php`. Dashboard: `frontend/pages/production-audit-health-history/`.

The existing Phase 111 calculation was extracted to `backend/php/services/production_audit_health_snapshot.php` and reused. The API offers localhost-only GET for latest 1–300 history records (optionally channel-filtered) and token-protected POST for an explicitly confirmed manual snapshot of the latest 1–500 sampled records per review stage. The POST writes one row per listed channel, in a transaction, using one snapshot ID. No scheduled or automatic snapshotting, repairs, approvals, or publishing.

These values reflect a **bounded global sample**, not full per-channel coverage. A channel can show zero because its records fell outside the sample; historical scene/image approvals may lack Phase 108 events. Different snapshot limits are not directly comparable. Only up to 200 channels are included by the current calculator. The history does not certify integrity or compliance. History rows are application append-only, not tamper-proof.

After backing up the database:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p nayak_ai_social < database\migrations\032_production_audit_health_history.sql"
python scripts/tests/check_audit_health_history.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_audit_health_history.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit-health-history/`. The write-token header is `X-App-Token`. Live MySQL/browser testing has not been performed here.
