# Phase 28 — Multi-Channel Production Manager

Open `frontend/pages/production/` from your local XAMPP site after pulling main. No new database migration is needed beyond previous migrations 005–014. The local-only PHP API `backend/php/api/orchestrator/production_dashboard.php` returns per-channel project and task counts, pending quality reviews, scene approvals, image queue states, media approvals and render results.

The dashboard is read-only and uses existing database tables. It includes a channel filter and manual refresh; it does not dispatch tasks, generate media, approve content or publish. Projects with no assigned channel are counted separately, not attributed to a channel. The dashboard currently has no authentication beyond the existing loopback-only API boundary, so do not expose XAMPP publicly. Windows runtime testing is pending.
