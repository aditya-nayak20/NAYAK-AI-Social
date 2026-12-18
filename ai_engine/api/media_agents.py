"""Review-first Voice and Video Editor agent orchestration.

Only staged images and approved narration are accepted. No uploads.
"""
from typing import Literal
from fastapi import APIRouter, Header, HTTPException
from pydantic import BaseModel, Field
from api.render import RenderRequest, render, require_token

router = APIRouter(prefix="/api/agents/media", tags=["media-agents"])

class MediaJob(BaseModel):
    narration: str = Field(min_length=1, max_length=3000)
    images: list[str] = Field(min_length=1, max_length=30)
    captions: list[str] = Field(default_factory=list, max_length=30)
    format: Literal["shorts", "long"] = "shorts"
    language: Literal["hi", "en"] = "hi"
    scene_seconds: int = Field(default=5, ge=2, le=30)
    reviewed: bool = False

@router.post("/render")
def render_approved_media(job: MediaJob, x_app_token: str | None = Header(default=None)):
    require_token(x_app_token)
    if not job.reviewed:
        raise HTTPException(status_code=422, detail="Explicit script and media review confirmation required")
    if job.captions and len(job.captions) != len(job.images):
        raise HTTPException(status_code=422, detail="One caption per image required")
    request = RenderRequest(
        images=job.images, narration=job.narration, captions=job.captions,
        format=job.format, voice_language=job.language, scene_seconds=job.scene_seconds,
    )
    result = render(request, x_app_token=x_app_token)
    return {"voice_agent": "windows_offline_tts", "editor_agent": "ffmpeg_slideshow",
            "reviewed": True, "result": result, "publishing_enabled": False}
