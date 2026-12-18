# Phase 94 — Multi-Channel AI Worker Reliability Report

New read-only API `backend/php/api/orchestrator/worker_reliability_report.php` reports per-channel and per-agent (planner/script/seo) task totals, queued/running/failed/awaiting-review counts, observed execution duration, and execution timeout warning counts for 7, 30 or 90 days. Optional `channel_id` query parameter filters results. The Pipeline Monitor has a new **AI Worker Reliability Report** section with a date-window selector.

**Definitions and limitations:** `draft_completion_percent` is awaiting-review divided by awaiting-review plus failed; it does not mean approved or published. Average observed execution time uses `execution_started_at` to `updated_at` for review-ready drafts only and is not provider latency. Timeout warnings use Phase 91 checkpoint timestamps and Phase 92 thresholds (30-minute activity, 60-minute runtime); they are not evidence of lease expiry. Tasks are included based on their `created_at` in the selected window, not execution completion date. No task retry, reset, takeover, upload or publishing is triggered. This phase has no new migration but requires migrations 028 and 029.

**Windows deployment:**

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_worker_reliability_report.py
E:\xampp\php\php.exe -l backend\php\api\orchestrator\worker_reliability_report.php
```

Dashboard: `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/pipeline-monitor/`. No Windows/MySQL live integration tests were run by the assistant.
