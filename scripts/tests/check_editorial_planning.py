"""Offline behavior checks: no credentials, provider network, or upload."""
import asyncio
import sys
import types
from pathlib import Path
from unittest.mock import AsyncMock, patch
from fastapi import HTTPException

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "ai_engine"))
render = types.ModuleType("api.render")
def require_token(token):
    if token != "test-token":
        raise HTTPException(403)
render.require_token = require_token
sys.modules["api.render"] = render
provider = types.ModuleType("providers.openrouter")
provider.generate_text = AsyncMock()
sys.modules["providers.openrouter"] = provider
from api import content_planning as planning

async def run():
    request = planning.BriefRequest(topic="श्री राम", format="shorts", language="Hindi")
    with patch.object(planning, "generate_text", new=AsyncMock(return_value={"text":"Original draft","model":"test:free"})) as model:
        try:
            await planning.brief(request, None)
        except HTTPException as e:
            assert e.status_code == 403
        else:
            raise AssertionError("Missing token accepted")
        model.assert_not_awaited()
        result = await planning.brief(request, "test-token")
        assert result["review_required"] is True and result["publishing_enabled"] is False
        assert "श्री राम" in model.call_args.args[0]
    for response in [{"text":"","model":"test:free"},{"text":"draft","model":"paid"}, {"text":"x"*10001,"model":"test:free"}]:
        with patch.object(planning,"generate_text",new=AsyncMock(return_value=response)):
            try:
                await planning.brief(request,"test-token")
            except HTTPException as e:
                assert e.status_code==502
            else:
                raise AssertionError("Invalid response accepted")
    with patch.object(planning,"generate_text",new=AsyncMock(side_effect=RuntimeError("secret"))):
        try:
            await planning.brief(request,"test-token")
        except HTTPException as e:
            assert e.status_code==502 and "secret" not in e.detail
        else:
            raise AssertionError("Provider failure accepted")
    print("Editorial AI checks passed (mocked token and provider).")

if __name__ == "__main__":
    asyncio.run(run())
