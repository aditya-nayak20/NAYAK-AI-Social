"""Phase 72: safe media-agent preflight; explicit flags for local voice/image generation."""
import argparse
import json
import os
from pathlib import Path
import re
import sys
from tempfile import TemporaryDirectory
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

ROOT = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser()
parser.add_argument("--voice", action="store_true", help="Actually synthesize one short local Windows WAV")
parser.add_argument("--image", action="store_true", help="Actually invoke local Diffusers image generation (may be slow)")
args = parser.parse_args()
results = []

def report(name, passed, detail):
    results.append({"check":name,"passed":bool(passed),"detail":detail})
    print(("[PASS] " if passed else "[FAIL] ") + name + ": " + detail)

image_src = (ROOT/"ai_engine/api/image_agents.py").read_text(encoding="utf-8")
media_src = (ROOT/"ai_engine/api/media_agents.py").read_text(encoding="utf-8")
voice_src = (ROOT/"ai_engine/agents/voice.py").read_text(encoding="utf-8")
render_src = (ROOT/"ai_engine/api/render.py").read_text(encoding="utf-8")
report("Image human-review gate", 'if not request.reviewed:' in image_src and 'ENABLE_LOCAL_IMAGE_AI' in image_src, "Approval and opt-in flags found")
report("Media human-review gate", 'if not job.reviewed:' in media_src and 'require_token(x_app_token)' in media_src, "Approval and token gates found")
report("Voice local-only implementation", 'os.name != "nt"' in voice_src and 'voice_windows.ps1' in voice_src, "Windows offline voice implementation found")
report("Render concurrency and staged files", "RENDER_SLOT" in render_src and "staged_file" in render_src, "Render slot and file validation present")

if args.voice:
    if os.name != "nt":
        report("Windows TTS live", False, "Windows required")
    else:
        sys.path.insert(0, str(ROOT/"ai_engine"))
        try:
            from agents.voice import synthesize
            import wave
            with TemporaryDirectory() as directory:
                wav = synthesize("This is a short offline voice test.", "en", Path(directory))
                with wave.open(str(wav), "rb") as audio:
                    ok = audio.getnframes() > 0 and audio.getframerate() > 0
                report("Windows TTS live", ok, "Temporary WAV verified; removed after test")
        except Exception as exc:
            report("Windows TTS live", False, type(exc).__name__)
if args.image:
    token = os.getenv("APP_WRITE_TOKEN", "")
    if len(token) < 24:
        report("Diffusers image live", False, "APP_WRITE_TOKEN missing from environment")
    else:
        payload = json.dumps({"prompt":"An original watercolor illustration of a small green tree on a plain white background","aspect":"shorts","seed":42,"reviewed":True}).encode()
        req = Request("http://127.0.0.1:8018/api/agents/images/generate", data=payload, method="POST", headers={"Content-Type":"application/json","X-App-Token":token})
        try:
            with urlopen(req, timeout=900) as response:
                data = json.loads(response.read(16384))
            ok = bool(re.fullmatch(r"ai_[a-f0-9]{24}\.png", str(data.get("filename","")))) and data.get("review_required") is True and data.get("publishing_enabled") is False
            report("Diffusers image live", ok, "Generated image remains staged locally; manual review required")
        except HTTPError as exc:
            report("Diffusers image live", False, "HTTP " + str(exc.code))
        except (URLError, TimeoutError, ValueError, OSError) as exc:
            report("Diffusers image live", False, type(exc).__name__)
print(json.dumps({"passed":sum(x["passed"] for x in results),"total":len(results),"voice_executed":args.voice,"image_executed":args.image}))
sys.exit(0 if all(x["passed"] for x in results) else 1)
