"""Loopback-only video renderer API with token authentication and staged-file allowlist."""
from pathlib import Path
import os
import re
import secrets
import subprocess
from fastapi import APIRouter, Header, HTTPException
from pydantic import BaseModel, Field
from video_engine.slideshow import render_slideshow

router = APIRouter(prefix="/api/video", tags=["video"])
ROOT = Path(__file__).resolve().parents[2]
IMAGE_DIR = ROOT / "storage" / "images"
AUDIO_DIR = ROOT / "storage" / "audio"
VIDEO_DIR = ROOT / "storage" / "videos"
SAFE_NAME = re.compile(r"^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}$")

class RenderRequest(BaseModel):
    images: list[str] = Field(min_length=1, max_length=30)
    audio: str | None = None
    format: str = "shorts"
    scene_seconds: int = Field(default=5, ge=2, le=30)

def staged_file(directory: Path, name: str) -> Path:
    if not SAFE_NAME.fullmatch(name) or name in (".", ".."):
        raise ValueError("Use a filename from the storage directory, not a path")
    target = (directory / name).resolve()
    if target.parent != directory.resolve():
        raise ValueError("Invalid storage path")
    if not target.is_file() or target.is_symlink():
        raise ValueError(f"Missing staged file: {name}")
    if target.stat().st_size > 25 * 1024 * 1024:
        raise ValueError("Staged file exceeds 25 MB")
    return target

@router.post("/render")
def render(request: RenderRequest, x_app_token: str | None = Header(default=None)):
    expected = os.getenv("APP_WRITE_TOKEN", "")
    if len(expected) < 24 or not x_app_token or not secrets.compare_digest(expected, x_app_token):
        raise HTTPException(status_code=403, detail="Local render token invalid")
    if request.format not in ("shorts", "long"):
        raise HTTPException(status_code=422, detail="Format must be shorts or long")
    try:
        images = [staged_file(IMAGE_DIR, name) for name in request.images]
        audio = staged_file(AUDIO_DIR, request.audio) if request.audio else None
        VIDEO_DIR.mkdir(parents=True, exist_ok=True)
        output = VIDEO_DIR / f"render_{secrets.token_hex(10)}.mp4"
        result = render_slideshow(images, output, request.scene_seconds, request.format == "shorts", audio)
        return {"status": "rendered", "video": result, "publishing_enabled": False}
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc))
    except (RuntimeError, subprocess.CalledProcessError, subprocess.TimeoutExpired):
        raise HTTPException(status_code=503, detail="Rendering failed; verify FFmpeg and staged media")
