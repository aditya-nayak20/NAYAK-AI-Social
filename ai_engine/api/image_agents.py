"""Optional local diffusion image generator. Never fetches remote image URLs or publishes."""
from pathlib import Path
from threading import BoundedSemaphore
from typing import Literal
import os
import secrets

from fastapi import APIRouter, Header, HTTPException
from pydantic import BaseModel, Field
from api.render import IMAGE_DIR, require_token

router = APIRouter(prefix="/api/agents/images", tags=["image-agents"])
SLOT = BoundedSemaphore(1)

class ImageRequest(BaseModel):
    prompt: str = Field(min_length=10, max_length=600)
    aspect: Literal["shorts", "long"] = "shorts"
    seed: int = Field(default=42, ge=0, le=2147483647)
    reviewed: bool = False

@router.post("/generate")
def generate_image(request: ImageRequest, x_app_token: str | None = Header(default=None)):
    require_token(x_app_token)
    if not request.reviewed:
        raise HTTPException(status_code=422, detail="Human prompt approval required")
    if os.getenv("ENABLE_LOCAL_IMAGE_AI", "0") != "1":
        raise HTTPException(status_code=403, detail="Local image generation is disabled")
    model_path = os.getenv("LOCAL_IMAGE_MODEL_PATH", "").strip()
    if not model_path or not Path(model_path).is_dir():
        raise HTTPException(status_code=503, detail="Install a licensed local Diffusers model and set LOCAL_IMAGE_MODEL_PATH")
    if not SLOT.acquire(blocking=False):
        raise HTTPException(status_code=409, detail="Image generation already running")
    try:
        try:
            import torch
            from diffusers import AutoPipelineForText2Image
        except ImportError as exc:
            raise HTTPException(status_code=503, detail="Optional torch/diffusers dependencies not installed") from exc
        device = "cuda" if torch.cuda.is_available() else "cpu"
        pipe = AutoPipelineForText2Image.from_pretrained(model_path, local_files_only=True)
        pipe = pipe.to(device)
        width, height = (512, 768) if request.aspect == "shorts" else (768, 512)
        generator = torch.Generator(device=device).manual_seed(request.seed)
        output = pipe(prompt=request.prompt, width=width, height=height,
                      num_inference_steps=20, generator=generator).images[0]
        IMAGE_DIR.mkdir(parents=True, exist_ok=True)
        filename = "ai_" + secrets.token_hex(12) + ".png"
        target = IMAGE_DIR / filename
        output.save(target, format="PNG")
        if target.stat().st_size > 25 * 1024 * 1024:
            target.unlink(missing_ok=True)
            raise HTTPException(status_code=422, detail="Generated image exceeds staging size limit")
        return {"filename": filename, "width": width, "height": height,
                "review_required": True, "publishing_enabled": False}
    except HTTPException:
        raise
    except Exception as exc:
        raise HTTPException(status_code=503, detail="Local diffusion failed; check model compatibility and GPU memory") from exc
    finally:
        SLOT.release()
