"""Token-protected loopback render API. Media is staged locally, never uploaded."""
from pathlib import Path
import os
import re
import secrets
import subprocess
from tempfile import TemporaryDirectory
from threading import BoundedSemaphore
from typing import Annotated, Literal
import wave

from fastapi import APIRouter, Header, HTTPException
from fastapi.responses import FileResponse
from pydantic import BaseModel, Field

from agents.voice import synthesize
from video_engine.captions import scene_srt
from video_engine.slideshow import render_slideshow

router = APIRouter(prefix="/api/video", tags=["video"])
ROOT = Path(__file__).resolve().parents[2]
IMAGE_DIR = ROOT / "storage" / "images"
AUDIO_DIR = ROOT / "storage" / "audio"
VIDEO_DIR = ROOT / "storage" / "videos"
SAFE_NAME = re.compile(r"^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}$")
RENDERED_NAME = re.compile(r"render_[0-9a-f]{20}\.mp4")
RENDER_SLOT = BoundedSemaphore(1)

class RenderRequest(BaseModel):
    images: list[str] = Field(min_length=1, max_length=30)
    audio: str | None = None
    format: Literal["shorts", "long"] = "shorts"
    scene_seconds: int = Field(default=5, ge=2, le=30)
    narration: str = Field(default="", max_length=3000)
    voice_language: Literal["hi", "en"] = "hi"
    captions: list[Annotated[str, Field(max_length=180)]] = Field(default_factory=list, max_length=30)

def require_token(value: str | None) -> None:
    expected = os.getenv("APP_WRITE_TOKEN", "")
    if len(expected) < 24 or not value or not secrets.compare_digest(expected.encode(), value.encode()):
        raise HTTPException(status_code=403, detail="Local render token invalid")

def staged_file(directory: Path, name: str) -> Path:
    if not SAFE_NAME.fullmatch(name):
        raise ValueError("Use a filename from the storage directory, not a path")
    candidate = directory / name
    target = candidate.resolve()
    if candidate.is_symlink() or target.parent != directory.resolve():
        raise ValueError("Invalid storage path")
    if not target.is_file():
        raise ValueError(f"Missing staged file: {name}")
    if target.stat().st_size > 25 * 1024 * 1024:
        raise ValueError("Staged file exceeds 25 MB")
    return target

@router.post("/render")
def render(request: RenderRequest, x_app_token: str | None = Header(default=None)):
    require_token(x_app_token)
    narration = request.narration.strip()
    if request.audio and narration:
        raise HTTPException(status_code=422, detail="Choose recorded audio or synthesized narration, not both")
    if request.captions and len(request.captions) != len(request.images):
        raise HTTPException(status_code=422, detail="Provide exactly one caption line per image")
    if not RENDER_SLOT.acquire(blocking=False):
        raise HTTPException(status_code=409, detail="A video is already rendering. Wait for it to finish.")
    try:
        images = [staged_file(IMAGE_DIR, name) for name in request.images]
        audio = staged_file(AUDIO_DIR, request.audio) if request.audio else None
        VIDEO_DIR.mkdir(parents=True, exist_ok=True)
        output = VIDEO_DIR / f"render_{secrets.token_hex(10)}.mp4"
        with TemporaryDirectory(prefix=".render-", dir=VIDEO_DIR) as folder:
            work = Path(folder)
            if narration:
                audio = synthesize(narration, request.voice_language, work)
                with wave.open(str(audio), "rb") as wav:
                    if wav.getnframes() > request.scene_seconds * len(images) * wav.getframerate():
                        raise ValueError("Narration is longer than the video. Add scenes or increase scene duration.")
            intermediate = work / "slideshow.mp4"
            result = render_slideshow(images, intermediate, request.scene_seconds,
                                      request.format == "shorts", audio)
            subtitles = scene_srt(request.captions, request.scene_seconds)
            ready = intermediate
            if subtitles:
                (work / "captions.srt").write_text(subtitles, encoding="utf-8")
                ready = work / "captioned.mp4"
                subprocess.run(
                    ["ffmpeg", "-hide_banner", "-loglevel", "error", "-nostdin", "-i", "slideshow.mp4",
                     "-vf", "subtitles=captions.srt:force_style='FontName=Nirmala UI,Alignment=2,MarginV=28'",
                     "-c:v", "libx264", "-preset", "veryfast", "-crf", "24", "-c:a", "copy",
                     "-movflags", "+faststart", "captioned.mp4"],
                    cwd=work, check=True, timeout=600, capture_output=True,
                )
            ready.replace(output)
        result.update(filename=output.name, size_bytes=output.stat().st_size,
                      captions_burned_in=bool(subtitles), narration_generated=bool(narration))
        return {"status": "rendered", "video": result, "publishing_enabled": False}
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except (RuntimeError, OSError, wave.Error, subprocess.CalledProcessError, subprocess.TimeoutExpired) as exc:
        raise HTTPException(status_code=503, detail="Rendering failed; check staged media, FFmpeg with subtitle support, and the Windows voice setting.") from exc
    finally:
        RENDER_SLOT.release()

@router.get("/download/{filename}")
def download(filename: str, x_app_token: str | None = Header(default=None)):
    require_token(x_app_token)
    target = VIDEO_DIR / filename
    if not RENDERED_NAME.fullmatch(filename) or target.is_symlink() or not target.is_file():
        raise HTTPException(status_code=404, detail="Rendered video not found")
    return FileResponse(target, media_type="video/mp4", filename=filename,
                        headers={"Cache-Control": "no-store"})
