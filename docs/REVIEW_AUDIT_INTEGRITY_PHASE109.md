# Phase 109 — Review Audit Integrity Checker

The read-only dashboard at `frontend/pages/review-audit-integrity/` runs a bounded consistency scan through `backend/php/api/orchestrator/review_audit_integrity.php`. Filters: optional project ID and latest 1–500 records per stage.

Checks:
- Script quality decisions versus `orchestrator_events`: missing, duplicate, or mismatched approval/rejection events.
- Scene and approved image statuses versus `orchestrator_visual_review_audit`: missing, duplicate or mismatched records.
- Final video reviews: missing review timestamp or media job no longer marked rendered.

**Limitations:** The scan is bounded and not exhaustive. Legacy scene/image approvals predate Phase 108 and may be flagged as missing; do not invent historical timestamps or backfill without evidence. Some inconsistencies can reflect later legitimate state changes or manual database edits. No reviewer identity, cryptographic tamper evidence, database permission audit, or automatic repairs are provided. This checker does not change any state or upload content.

Requires migration `031_visual_review_audit.sql` and earlier project migrations. No new SQL migration for Phase 109. Browser, PHP and live MySQL integration tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_review_audit_integrity.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\review_audit_integrity.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/review-audit-integrity/`.
