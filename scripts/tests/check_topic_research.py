"""Offline route tests; no provider requests or credentials required."""
import os
import sys
import unittest
from pathlib import Path
from unittest.mock import AsyncMock, patch
from fastapi import FastAPI
from fastapi.testclient import TestClient

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "ai_engine"))
from api import topic_research as research

app = FastAPI()
app.include_router(research.router)
client = TestClient(app)
TOKEN = "fixture-token-not-a-real-secret"
HEADERS = {"X-App-Token": TOKEN}
SEARCH = {"items": [{"id": {"videoId": "abcdefghijk"}}, {"id": {"videoId": "lmnopqrstuv"}}, {"id": {"videoId": "abcdefghijk"}}]}
DETAILS = {"items": [
    {"id": "lmnopqrstuv", "snippet": {"title": "B", "channelTitle": "Channel"}, "statistics": {}},
    {"id": "abcdefghijk", "snippet": {"title": "A", "channelTitle": "Channel"}, "statistics": {"viewCount": "123"}},
]}

class ResearchTests(unittest.TestCase):
    def setUp(self):
        self.env = patch.dict(os.environ, {"APP_WRITE_TOKEN": TOKEN, "YOUTUBE_DATA_API_KEY": "fixture-key"})
        self.env.start()
        self.addCleanup(self.env.stop)
        # No live transport (including proxy setup) is used by route fixtures.
        self.transport = patch.object(research.httpx, "AsyncClient")
        self.transport.start().return_value.__aenter__ = AsyncMock(return_value=object())
        self.addCleanup(self.transport.stop)

    def test_auth_and_validation(self):
        with patch.object(research, "youtube_get", new_callable=AsyncMock) as fetch:
            self.assertEqual(client.post("/api/research/discover", json={"query":"test"}).status_code, 403)
            self.assertEqual(client.post("/api/research/discover", json={"query":"test","days":91}, headers=HEADERS).status_code, 422)
            fetch.assert_not_called()

    def test_discovery_uses_public_fields_and_preserves_order(self):
        with patch.object(research, "youtube_get", new_callable=AsyncMock, side_effect=[SEARCH, DETAILS]) as fetch, patch.object(research, "generate_text", new_callable=AsyncMock) as model:
            response = client.post("/api/research/discover", json={"query":"test"}, headers=HEADERS)
            self.assertEqual(response.status_code, 200, response.text)
            data = response.json()
            self.assertEqual([v["video_id"] for v in data["videos"]], ["abcdefghijk","lmnopqrstuv"])
            self.assertEqual(data["videos"][0]["view_count"], "123")
            self.assertIsNone(data["videos"][1]["view_count"])
            self.assertFalse(data["publishing_enabled"])
            self.assertEqual(fetch.await_count, 2)
            self.assertEqual(fetch.await_args_list[0].args[1], "/search")
            self.assertEqual(fetch.await_args_list[1].args[2]["id"], "abcdefghijk,lmnopqrstuv")
            model.assert_not_called()

    def test_empty_uses_only_search(self):
        with patch.object(research, "youtube_get", new_callable=AsyncMock, return_value={"items":[]}) as fetch:
            response = client.post("/api/research/discover", json={"query":"test"}, headers=HEADERS)
            self.assertEqual(response.status_code, 200)
            self.assertEqual(response.json()["videos"], [])
            self.assertEqual(fetch.await_count, 1)

    def test_ideas_independent(self):
        with patch.object(research, "generate_text", new_callable=AsyncMock, return_value={"text":"original ideas","model":"test:free"}) as model, patch.object(research, "youtube_get", new_callable=AsyncMock) as fetch:
            response = client.post("/api/research/ideas", json={"niche":"mythology"}, headers=HEADERS)
            self.assertEqual(response.status_code, 200)
            self.assertTrue(response.json()["review_required"])
            self.assertIn("mythology", model.await_args.args[0])
            self.assertIn("Do not claim", model.await_args.args[0])
            fetch.assert_not_called()

    def test_no_key_fails_closed(self):
        with patch.dict(os.environ, {"YOUTUBE_DATA_API_KEY":""}):
            self.assertEqual(client.post("/api/research/discover", json={"query":"test"}, headers=HEADERS).status_code, 503)

if __name__ == "__main__":
    unittest.main()
