# Phase 102 — Approval Workflow Navigation

The Phase 101 approval inbox now includes the corresponding `project_id` for pending scripts, scenes, generated images and rendered videos. Each item has an **Open project review** link to the existing Pipeline Monitor. The link passes a numeric project ID and optional review-kind/item context through URL query parameters. The Pipeline Monitor validates the positive numeric project ID, pre-fills the project input and focuses **Inspect video pipeline**. It does not auto-click the button.

This is **project-level navigation**, not guaranteed automatic scrolling or selecting the exact script/scene/image/video item. The operator must inspect the project and use the existing dedicated human-review controllers. There are no automatic approvals, rejections, renders or uploads.

No SQL migration. Phase 101 inbox and previous review migrations must already be installed.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_approval_navigation.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\production_approval_inbox.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/approval-center/`. Code committed; Windows/browser/MySQL tests have not been run.
