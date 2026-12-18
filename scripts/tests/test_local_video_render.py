"""Phase 73: opt-in local image+voice+MP4 render smoke test, no publishing.
Creates one original test image with Pillow and invokes local authenticated media render.
"""
import argparse
import json
import os
from pathlib import Path
import re
import sys
import uuid
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

ROOT = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser()
parser.add_argument("--render", action="store_true", help="Explicitly create a staged test PNG and render an MP4 using local Windows TTS and FFmpeg")
args = parser.parse_args()
media = (ROOT/"ai_engine/api/media_agents.py").read_text(encoding="utf-8")
render = (ROOT/"ai_engine/api/render.py").read_text(encoding="utf-8")
checks = {
 "Media endpoint registered": '@router.post("/render")' in media and 'prefix="/api/agents/media"' in media,
 "Human approval required": 'if not job.reviewed:' in media,
 "Local render invoked": 'result = render(request, x_app_token=x_app_token)' in media,
 "Voice narration wired": 'synthesize(narration, request.voice_language, work)' in render,
 "FFmpeg slideshow wired": 'render_slideshow(images, intermediate' in render,
 "Publishing disabled": '"publishing_enabled": False' in media,
}
for name, ok in checks.items():
 print(("[PASS] " if ok else "[FAIL] ") + name)
if not all(checks.values()):
 sys.exit(1)
if not args.render:
 print("Static checks only. Use --render for one real local MP4 render (CPU/disk usage).")
 sys.exit(0)
token = os.getenv("APP_WRITE_TOKEN", "")
if len(token) < 24:
 print("FAIL: APP_WRITE_TOKEN is missing or too short.", file=sys.stderr)
 sys.exit(2)
try:
 from PIL import Image, ImageDraw
except ImportError:
 print("FAIL: Pillow required (pip install Pillow).", file=sys.stderr)
 sys.exit(2)
image_dir = ROOT/"ai_engine/storage/images"
image_dir.mkdir(parents=True, exist_ok=True)
filename = "test_" + uuid.uuid4().hex + ".png"
image_path = image_dir/filename
try:
 img = Image.new("RGB", (512,768), (245,248,252))
 draw = ImageDraw.Draw(img)
 draw.rectangle((80,190,432,570), outline=(45,100,150), width=8)
 draw.text((110,350), "LOCAL VIDEO TEST", fill=(25,60,90))
 img.save(image_path, format="PNG")
 payload = {"narration":"This is a short local video rendering test.","images":[filename],"captions":[],"format":"shorts","language":"en","scene_seconds":12,"reviewed":True}
 req = Request("http://127.0.0.1:8018/api/agents/media/render", data=json.dumps(payload).encode(), method="POST", headers={"Content-Type":"application/json","X-App-Token":token})
 try:
  with urlopen(req, timeout=900) as response:
   body=json.loads(response.read(65536))
  result=body.get("result",{})
  video=result.get("video",{})
  out=video.get("filename","")
  ok=body.get("publishing_enabled") is False and result.get("status")=="rendered" and bool(re.fullmatch(r"render_[a-f0-9]{20}\.mp4",out))
  if ok:
   target=ROOT/"ai_engine/storage/videos"/out
   ok=target.is_file() and target.stat().st_size>0
  print(("[PASS]" if ok else "[FAIL]")+" Local MP4 render; "+("file="+out if ok else "unexpected response or missing MP4"))
  print("Generated MP4 remains local. No YouTube/Facebook/Instagram upload attempted.")
  sys.exit(0 if ok else 1)
 except HTTPError as exc:
  print("FAIL: FastAPI returned HTTP",exc.code)
  sys.exit(1)
 except (URLError,TimeoutError,OSError,ValueError) as exc:
  print("FAIL: Local render request:",type(exc).__name__)
  sys.exit(1)
finally:
 image_path.unlink(missing_ok=True)
