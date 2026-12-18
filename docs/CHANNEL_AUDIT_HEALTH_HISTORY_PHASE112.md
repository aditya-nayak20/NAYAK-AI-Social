# Phase 112 — Channel Audit Health History

Migration `database/migrations/032_channel_audit_health_history.sql` adds `channel_audit_health_history` for append-only application snapshots of sampled review consistency. The Phase 111 calculation was extracted to `backend/php/services/production_audit_health_snapshot.php` so both the live read-only summary and manual snapshot use the same logic.

`backend/php/api/orchestrator/channel_audit_health_history.php` provides localhost-only GET history (max 200 rows) and explicit POST snapshot (APP_WRITE_TOKEN plus `RECORD_AUDIT_HEALTH_SNAPSHOT`). A POST records one row per channel in a transaction, with a shared random snapshot ID and the per-stage sampled review/issue counts. The dashboard at `frontend/pages/channel-audit-history/` offers manual snapshot and history viewing.

Snapshots are **sampled** from the latest N records per stage across all channels, not comprehensive coverage. Comparing different sample limits or unequal channel activity can be misleading. Legacy visual reviews predate Phase 108 audit logs. No automated snapshots, review decisions, repairs, or YouTube publishing occur. Reviewer identity and cryptographic tamper evidence are not available. The schema retains history when a channel exists; deleting a channel with history is restricted.

Apply migrations 031 and 032 before use. On Windows PowerShell:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p nayak_ai_social < database\migrations\032_channel_audit_health_history.sql"
python scripts/tests/check_channel_audit_health_history.py
E:\xampp\php\php.exe -l backend\php\services\production_audit_health_snapshot.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\channel_audit_health_history.php
```
Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/channel-audit-history/`. Live PHP/MySQL/browser testing has not been performed here.
