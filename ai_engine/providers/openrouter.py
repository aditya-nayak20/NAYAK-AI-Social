"""OpenRouter free-model text generation. No secret logging or model fallback billing."""
import os
import httpx

URL = "https://openrouter.ai/api/v1/chat/completions"

async def generate_text(prompt: str) -> dict:
    key = os.getenv("OPENROUTER_API_KEY", "").strip()
    model = os.getenv("OPENROUTER_MODEL", "").strip()
    if not key or not model:
        raise ValueError("Set OPENROUTER_API_KEY and OPENROUTER_MODEL in local environment")
    if not model.endswith(":free"):
        raise ValueError("Only explicitly configured :free OpenRouter models are allowed")
    async with httpx.AsyncClient(timeout=90.0) as client:
        response = await client.post(URL, headers={"Authorization": f"Bearer {key}", "Content-Type": "application/json"},
            json={"model": model, "messages": [{"role": "user", "content": prompt}], "max_tokens": 1000, "temperature": 0.7})
        response.raise_for_status()
        payload = response.json()
    choices = payload.get("choices") or []
    if not choices:
        raise ValueError("No model response")
    return {"text": choices[0].get("message", {}).get("content", ""), "model": model}
