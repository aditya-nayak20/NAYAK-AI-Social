"""Phase 70: read-only PHP/FastAPI bridge contract and optional auth-negative test.
Never sends a valid token or requests AI generation.
"""
from pathlib import Path
import argparse
import json
import re
import sys
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

root = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser()
parser.add_argument("--live", action="store_true", help="Check local FastAPI and reject unauthenticated generation")
args = parser.parse_args()
results = []

def check(name, passed, detail):
    results.append({"name": name, "passed": bool(passed), "detail": detail})
    print(("[PASS] " if passed else "[FAIL] ") + name + ": " + detail)

php = (root / "backend/php/services/ai_agents.php").read_text(encoding="utf-8")
python = (root / "ai_engine/api/agents.py").read_text(encoding="utf-8")
render = (root / "ai_engine/api/render.py").read_text(encoding="utf-8")
main = (root / "ai_engine/main.py").read_text(encoding="utf-8")
fields = ("agent", "topic", "format", "language", "niche", "content_instructions", "revision_feedback")
check("Bridge route", "/api/agents/generate" in php and 'prefix="/api/agents"' in python and '@router.post("/generate")' in python and "app.include_router(agents_router)" in main, "PHP and FastAPI route definitions")
check("Request fields", all(re.search(r"\b" + re.escape(f) + r"\b", php) and re.search(r"\b" + re.escape(f) + r"\b", python) for f in fields), "All expected request fields present in both implementations")
check("Response fields", all(k in php and k in python for k in ("draft", "model", "review_required")), "Draft response fields")
check("Auth gate", "X-App-Token" in php and "require_token(x_app_token)" in python and "compare_digest" in render, "Local token header and comparison are present")
check("No direct upload in agent route", "youtube" not in python.lower() and "upload" not in php.lower(), "Text agent route contains no publishing implementation")
if args.live:
    try:
        with urlopen("http://127.0.0.1:8018/health", timeout=5) as response:
            body = json.loads(response.read(16384))
        check("FastAPI live health", body.get("status") == "ok" and body.get("publishing_enabled") is False, "Local health response")
    except (URLError, ValueError, TimeoutError) as exc:
        check("FastAPI live health", False, type(exc).__name__)
    payload = json.dumps({"agent":"script","topic":"Authorization probe","format":"shorts"}).encode()
    request = Request("http://127.0.0.1:8018/api/agents/generate", data=payload, headers={"Content-Type":"application/json"}, method="POST")
    try:
        with urlopen(request, timeout=5) as response:
            check("Unauthenticated generation rejected", False, "Unexpected HTTP " + str(response.status))
    except HTTPError as exc:
        check("Unauthenticated generation rejected", exc.code in (401,403), "HTTP " + str(exc.code))
    except (URLError, TimeoutError) as exc:
        check("Unauthenticated generation rejected", False, type(exc).__name__)
print(json.dumps({"checks": len(results), "failed": sum(not x["passed"] for x in results), "live": args.live, "results": results}, indent=2))
sys.exit(1 if any(not x["passed"] for x in results) else 0)
