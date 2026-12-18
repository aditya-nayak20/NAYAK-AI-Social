"""Phase 75: static regression guard for per-channel queue claim.
Does not connect to MySQL or execute tasks.
"""
from pathlib import Path
import re
import sys

root = Path(__file__).resolve().parents[2]
src = (root/"backend/php/api/orchestrator/run_once.php").read_text(encoding="utf-8")
checks = {
 "Queue claim joins projects": bool(re.search(r"JOIN\s+projects\s+p\s+ON\s+p\.id\s*=\s*t\.project_id",src,re.I)),
 "Queue claim checks channel enabled": bool(re.search(r"c\.enabled\s*=\s*1",src,re.I)),
 "Queue claim checks paused flag": bool(re.search(r"COALESCE\s*\(\s*pc\.paused\s*,\s*0\s*\)\s*=\s*0",src,re.I)),
 "Queue claim still selects queued tasks": "t.status='queued'" in src,
 "Queue claim preserves deterministic order": bool(re.search(r"ORDER\s+BY\s+t\.id\s+ASC",src,re.I)),
 "Queue claim still locks selection": bool(re.search(r"LIMIT\s+1\s+FOR\s+UPDATE",src,re.I)),
 "Agent results still require review": "status='awaiting_review'" in src,
}
for name, ok in checks.items():
 print(("[PASS] " if ok else "[FAIL] ") + name)
sys.exit(0 if all(checks.values()) else 1)
