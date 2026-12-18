# Phase 107 — Unified Production Audit Dashboard

The read-only dashboard at `frontend/pages/production-audit/` combines four categories of production review records. Filter by project ID or stage; inspect the corresponding project from each record.

- **Scripts:** historical quality_approved/quality_rejected events from `orchestrator_events`; structured notes are shown for Phase 105 events.
- **Scenes:** current approved/rejected scene statuses. `created_at` is the scene creation timestamp, **not the decision timestamp**. No immutable scene review event is stored yet.
- **Images:** current approved image statuses. `updated_at` is a reference status-update timestamp, **not a verified reviewer decision timestamp**. No immutable image review event is stored yet.
- **Final videos:** persisted approved/rejected decisions, notes and reviewed_at from `orchestrator_video_final_reviews`.

The API `backend/php/api/orchestrator/unified_production_audit.php` is localhost-only and GET-only, caps results at 100, and uses parameterized project filters. It does not perform any approvals, rendering, uploads or automated actions. No verified reviewer identity is recorded. For scenes/images, this is a unified **review record view**, not a complete historical audit trail. All displayed text is rendered using DOM textContent.

No new SQL migration. Existing orchestrator/scene/image/final review migrations are required. Live Windows/MySQL/browser testing remains pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_unified_production_audit.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\unified_production_audit.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/production-audit/`.
