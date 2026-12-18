# Phase 105 — Script Review Decision Center

The Phase 104 Script Quality Review Panel now supports explicit **Approve script quality** and **Reject script quality** actions. Rejection requires at least 10 characters of notes (maximum 1000). Each click requires a browser confirmation and a fresh APP_WRITE_TOKEN; the token is not saved.

The new localhost-only POST endpoint `backend/php/api/orchestrator/script_quality_decision.php` checks the task belongs to the specified project, is a script task awaiting review, and has a pending quality report. In one MySQL transaction it changes the quality review to approved/rejected and writes an `orchestrator_events` audit record with the decision and notes. A second attempt returns HTTP 409. The older `quality_decision.php` endpoint remains unchanged; this new endpoint adds project-scoped validation and notes for the new panel.

**Safety:** Script approval is not final video approval or YouTube upload authorization. This feature never renders or publishes. Reviewers must independently check originality, rights, factual claims and platform policies. Event details contain operator-entered notes, so avoid secrets or personal data.

No new SQL migration; existing quality-review and orchestrator-events tables are required. Windows/PHP/MySQL/browser live tests have not been performed.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_script_review_decision.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\script_quality_decision.php
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/approval-center/` and select **Open project review**, then **Inspect video pipeline**.
