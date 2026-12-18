# Phase 101 — AI Production Approval Center

A consolidated **read-only** human-review inbox is available at `frontend/pages/approval-center/`.

Endpoint `backend/php/api/orchestrator/production_approval_inbox.php?limit=50` is localhost-only and returns four categories (maximum 100 items each): script tasks with `orchestrator_quality_reviews.status='needs_review'`, script scenes `pending_review`, generated scene images `generated`, and rendered media jobs without a row in `orchestrator_video_final_reviews`. Counts are limited to the returned rows, not global totals. Results include channel, project, item ID and timestamp. Actual approvals remain in existing dedicated token-protected endpoints; this feature intentionally does not approve, render, retry, or publish.

No new SQL migration, but previous quality, scene, image, media and final-review migrations must be applied. The inbox requires human originality, copyright and platform-policy review before any upload.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_production_approval_inbox.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_approval_inbox.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/approval-center/`. Code committed; no live Windows/MySQL tests performed.
