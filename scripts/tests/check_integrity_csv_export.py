"""Phase 110 CSV export static safety checks."""
from pathlib import Path
import sys
r=Path(__file__).resolve().parents[2]
js=(r/"frontend/pages/review-audit-integrity/integrity.js").read_text()
html=(r/"frontend/pages/review-audit-integrity/index.html").read_text()
checks={
 "Export button disabled initially":'id="integrity-export" disabled' in html,
 "Last scan only":"let lastIntegrityReport=null" in js and "lastIntegrityReport=data" in js,
 "Invalidates on new scan":"lastIntegrityReport=null;exportButton.disabled=true" in js,
 "Export enabled on success":"lastIntegrityReport=data;exportButton.disabled=false" in js,
 "CSV quote escaping":'guarded.replace(/"/g' in js,
 "Spreadsheet formula guard":"[=+@-]" in js,
 "CSV UTF8 BOM":r"'﻿'" in js,
 "Client blob export":"new Blob([csv]" in js and "URL.createObjectURL(blob)" in js,
 "No write API":'method:\'POST\'' not in js and 'fetch(' in js,
}
for label,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+label)
sys.exit(0 if all(checks.values()) else 1)
