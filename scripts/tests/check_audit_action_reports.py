"""Static report/CSV safety contract checks; run PHP test separately."""
from pathlib import Path
root=Path(__file__).resolve().parents[2]
api=(root/"backend/php/api/orchestrator/production_audit_action_management.php").read_text()
helper=(root/"backend/php/lib/audit_action_csv.php").read_text()
ui=(root/"frontend/pages/production-audit-action-reports/reports.js").read_text()
html=(root/"frontend/pages/production-audit-action-reports/index.html").read_text()
assert "require_method('GET');require_local_request()" in api
assert "['json','csv','summary_csv']" in api and "$format==='csv'?2000:200" in api
assert "audit_send_csv('audit-actions.csv'" in api and "audit_send_csv('audit-action-summary.csv'" in api
assert "GROUP BY status,priority,owner_type,deadline_state,escalated" in api
assert "matching_total" in api and "truncated" in api and "audit_csv_id" in api
assert all(x not in api for x in ("INSERT INTO","UPDATE ","DELETE FROM"))
assert "fputcsv($stream,array_map('audit_csv_cell',$row)" in helper and "php://temp" in helper
assert "＝＋－＠" in helper and "X-Report-Truncated" in helper and "X-Content-Type-Options: nosniff" in helper
assert "textContent" in ui and "innerHTML" not in ui and "URL.revokeObjectURL" in ui
assert "applied=null" in ui and "X-Report-Truncated" in ui and 'src="reports.js"' in html
print("[PASS] Read-only filters, row cap, summary export, CSV safeguards and UI contract.")
