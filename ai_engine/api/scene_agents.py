import json
from fastapi import APIRouter, Header, HTTPException
from pydantic import BaseModel, Field
from api.render import require_token
from providers.openrouter import generate_text
router=APIRouter(prefix="/api/agents/scenes",tags=["scene-agents"])
class Request(BaseModel):
 script:str=Field(min_length=20,max_length=3000)
 format:str=Field(pattern="^(shorts|long)$")
 count:int=Field(default=5,ge=2,le=8)
@router.post("/plan")
async def plan(req:Request,x_app_token:str|None=Header(default=None)):
 require_token(x_app_token)
 prompt=f"Return only valid JSON object with scenes array of exactly {req.count} items. Each item has narration (excerpt from script) and image_prompt (original visual description, 10-600 characters). No extra claims, no copyrighted characters or impersonation. Video format {req.format}. Script: {req.script}"
 try:
  response=await generate_text(prompt)
  raw=response.get("text","").strip()
  if raw.startswith("```"):
   raw=raw.split("\n",1)[-1].rsplit("```",1)[0].strip()
  data=json.loads(raw);scenes=data["scenes"]
  if not isinstance(scenes,list) or len(scenes)!=req.count:raise ValueError("Invalid scene count")
  clean=[]
  for s in scenes:
   n=s["narration"].strip();p=s["image_prompt"].strip()
   if not n or len(n)>1500 or not 10<=len(p)<=600:raise ValueError("Invalid scene")
   clean.append({"narration":n,"image_prompt":p})
  return {"scenes":clean,"review_required":True,"publishing_enabled":False}
 except Exception:raise HTTPException(status_code=502,detail="AI scene planning failed or returned invalid JSON")
