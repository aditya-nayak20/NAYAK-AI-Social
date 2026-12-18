# Phase 108 — Scene and Image Review Audit Records

Migration `database/migrations/031_visual_review_audit.sql` creates `orchestrator_visual_review_audit` with an append-only application write path, review kind, scene ID, decision, optional notes and timestamp. Existing `scene_review.php` now writes scene approval/rejection records in the same MySQL transaction as the status change. `scene_image.php` now records image approvals in its existing transaction. The unified production audit reads these recorded decisions instead of inferring decisions from current statuses or creation timestamps.

**Apply migration before using scene/image approvals or the unified audit page**, otherwise the database operations fail. No historical backfill is attempted: old scene/image decisions cannot be reconstructed reliably. Image rejection is not currently supported by the existing workflow; therefore only image approvals are recorded. Reviewer identity is not available. Audit immutability is enforced by application code (no update/delete audit path), not by database privileges or cryptographic tamper evidence. Database administrators can still change records; consider restricted DB grants and tamper-evident logging in a future phase.

Run on Windows XAMPP, after backup:
```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
E:\xampp\mysql\bin\mysql.exe -u root -p nayak_ai_social < database\migrations\031_visual_review_audit.sql
python scripts/tests/check_visual_review_audit.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\scene_review.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\scene_image.php
E:\xampp\php\php.exe -l backend\php\api\orchestrator\unified_production_audit.php
```
If PowerShell rejects input redirection `<`, run `cmd /c "E:\xampp\mysql\bin\mysql.exe -u root -p nayak_ai_social < database\migrations\031_visual_review_audit.sql"`.

No publishing or rendering is triggered. Live MySQL/browser tests have not been performed.
