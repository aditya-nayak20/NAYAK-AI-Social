"""Phase 71: opt-in local Script/SEO AI smoke test. Requires explicit --live.
Makes two real OpenRouter-backed draft requests; does not save, queue or publish.
"""
import argparse
import json
import os
from pathlib import Path
import sys
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

parser = argparse.ArgumentParser()
parser.add_argument("--live", action="store_true", help="Explicitly allow two real AI generation requests")
parser.add_argument("--topic", default="Three practical ways to save water at home")
parser.add_argument("--language", choices=["Hindi", "English", "Rajasthani"], default="Hindi")
parser.add_argument("--format", choices=["shorts", "long"], default="shorts")
args = parser.parse_args()
if not args.live:
    print("No generation performed. Use --live to explicitly request two drafts (may incur API usage).")
    sys.exit(0)
token = os.getenv("APP_WRITE_TOKEN", "")
if len(token) < 24:
    print("FAIL: APP_WRITE_TOKEN missing or too short. Set it in this shell without printing it.", file=sys.stderr)
    sys.exit(2)
if not 1 <= len(args.topic) <= 300:
    print("FAIL: topic must be 1–300 characters.", file=sys.stderr)
    sys.exit(2)
results = []
for agent in ("script", "seo"):
    payload = {
        "agent": agent, "topic": args.topic, "format": args.format,
        "language": args.language, "niche": "Educational", "content_instructions": "",
        "revision_feedback": ""
    }
    request = Request(
        "http://127.0.0.1:8018/api/agents/generate",
        data=json.dumps(payload).encode("utf-8"),
        headers={"Content-Type": "application/json", "X-App-Token": token},
        method="POST"
    )
    try:
        with urlopen(request, timeout=125) as response:
            body = json.loads(response.read(65537))
            ok = response.status == 200 and body.get("agent") == agent and isinstance(body.get("draft"), str) and bool(body["draft"].strip()) and body.get("review_required") is True and body.get("publishing_enabled") is False
            results.append({"agent": agent, "passed": ok, "model": str(body.get("model", "unknown"))[:100]})
    except HTTPError as exc:
        results.append({"agent": agent, "passed": False, "http_status": exc.code})
    except (URLError, TimeoutError, ValueError, OSError) as exc:
        results.append({"agent": agent, "passed": False, "error_type": type(exc).__name__})
for result in results:
    print(json.dumps(result, ensure_ascii=False))
print("Drafts are not printed, stored, queued or published. Human review remains required.")
sys.exit(1 if len(results) != 2 or not all(r["passed"] for r in results) else 0)
