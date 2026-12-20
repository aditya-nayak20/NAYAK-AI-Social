from pathlib import Path
import os
from fastapi import FastAPI, HTTPException, Header
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from dotenv import load_dotenv
from providers.openrouter import generate_text
from orchestrator.pipeline import plan_job
from api.render import router as render_router, require_token
from api.agents import router as agents_router
from api.media_agents import router as media_agents_router
from api.image_agents import router as image_agents_router
from api.scene_agents import router as scene_agents_router
from api.topic_research import router as topic_research_router
from api.content_planning import router as editorial_router

load_dotenv(Path(__file__).resolve().parents[1] / "config" / ".env")
app = FastAPI(title="NAYAK AI Social", version="26.12.18")
app.add_middleware(CORSMiddleware, allow_origins=["http://localhost", "http://127.0.0.1", "http://localhost:80", "http://127.0.0.1:80"], allow_methods=["GET", "POST"], allow_headers=["Content-Type", "X-App-Token"])
app.include_router(render_router)
app.include_router(agents_router)
app.include_router(media_agents_router)
app.include_router(image_agents_router)
app.include_router(scene_agents_router)
app.include_router(topic_research_router)
app.include_router(editorial_router)

class ContentRequest(BaseModel):
    topic: str = Field(min_length=1, max_length=300)
    format: str = "shorts"
    language: str = "Hindi"

@app.get("/health")
def health():
    return {"status": "ok", "version": "26.12.18", "publishing_enabled": False}

@app.post("/api/plan")
def plan(request: ContentRequest):
    try:
        return plan_job(request.topic, request.format)
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))

@app.post("/api/draft")
async def draft(request: ContentRequest, x_app_token: str | None = Header(default=None)):
    require_token(x_app_token)
    try:
        job = plan_job(request.topic, request.format)
        prompt = (
            f"Create an original {request.format} video script in {request.language} about {request.topic}. "
            "Return: hook, factual script, scene ideas, voiceover, SEO title and description. "
            "Avoid fabricated claims and copyrighted excerpts. This is a draft for human review."
        )
        result = await generate_text(prompt)
        return {"job": job, "draft": result, "review_required": True}
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))
    except Exception:
        raise HTTPException(status_code=502, detail="AI provider unavailable; check configuration and provider limits")

