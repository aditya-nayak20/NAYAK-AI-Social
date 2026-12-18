# Phase 104 — Script Quality Review Panel

Phase 104 adds a localhost-only, read-only API at `backend/php/api/orchestrator/script_quality_review_detail.php?project_id=1&task_id=2` that validates the script task belongs to the requested project, reads the stored `result_json.draft`, quality status, heuristic score, warnings and review timestamps. The Pipeline Monitor displays the script in a wrapping preformatted panel using `textContent` and includes an exact `data-review-script-id` marker. The Phase 103 Approval Center deep link can now highlight the script review panel after the operator clicks **Inspect video pipeline**.

The panel does not approve, reject, change a task, render or upload. Existing human quality-review actions remain separate. A high heuristic score is not proof of originality, copyright clearance, factual accuracy or YouTube policy compliance. The current project inspector shows the latest script task, so a deep link to an older script task may not be available in the panel.

No SQL migration; previous task and quality-review migrations are required. Windows/MySQL/browser integration tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_script_quality_review_panel.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\script_quality_review_detail.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`.
