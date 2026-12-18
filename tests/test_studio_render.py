"""Integration test: real FFmpeg render and authenticated download; no external API."""
import json
import os
from pathlib import Path
import shutil
import struct
import subprocess
import sys
import tempfile
import unittest
import wave
import zlib
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "ai_engine"))
from fastapi import FastAPI
from fastapi.testclient import TestClient
from api import render
from video_engine.captions import scene_srt


def png(width, height):
    def chunk(name, body):
        return struct.pack(">I", len(body)) + name + body + struct.pack(">I", zlib.crc32(name + body))
    rows = (b"\0" + bytes((10, 40, 90)) * width) * height
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">2I5B", width, height, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(rows)) + chunk(b"IEND", b""))


class StudioRenderTest(unittest.TestCase):
    def test_scene_caption_timing(self):
        self.assertEqual(scene_srt(["", "सिया"], 5), "1\n00:00:05,000 --> 00:00:10,000\nसिया\n")

    def test_validation_and_render(self):
        app = FastAPI()
        app.include_router(render.router)
        api = TestClient(app)
        token = "test-only-token-with-more-than-24-characters"
        headers = {"X-App-Token": token}
        with tempfile.TemporaryDirectory() as directory, patch.dict(os.environ, {"APP_WRITE_TOKEN": token}):
            root = Path(directory)
            image, audio, video = (root / name for name in ("images", "audio", "videos"))
            image.mkdir()
            audio.mkdir()
            (image / "scene.png").write_bytes(png(32, 48))
            with wave.open(str(audio / "voice.wav"), "wb") as recording:
                recording.setparams((1, 2, 8000, 0, "NONE", ""))
                recording.writeframes(b"\x00\x00" * 8000)
            with patch.multiple(render, IMAGE_DIR=image, AUDIO_DIR=audio, VIDEO_DIR=video):
                req = {"images": ["scene.png"], "audio": "voice.wav", "scene_seconds": 2, "captions": ["Local test"]}
                self.assertEqual(api.post("/api/video/render", json=req).status_code, 403)
                self.assertEqual(api.post("/api/video/render", headers=headers, json={**req, "images": ["missing.png"]}).status_code, 422)
                self.assertEqual(api.post("/api/video/render", headers=headers, json={**req, "captions": ["One", "Two"]}).status_code, 422)
                self.assertEqual(api.post("/api/video/render", headers=headers, json={**req, "narration": "Hi"}).status_code, 422)
                if not shutil.which("ffmpeg") or not shutil.which("ffprobe"):
                    self.skipTest("FFmpeg and FFprobe are not installed")
                response = api.post("/api/video/render", headers=headers, json=req)
                self.assertEqual(response.status_code, 200, response.text)
                result = response.json()
                self.assertFalse(result["publishing_enabled"])
                self.assertTrue(result["video"]["captions_burned_in"])
                filename = result["video"]["filename"]
                target = "/api/video/download/" + filename
                self.assertEqual(api.get(target).status_code, 403)
                self.assertEqual(api.get(target, headers=headers).content, (video / filename).read_bytes())
                meta = json.loads(subprocess.check_output(["ffprobe", "-v", "error", "-show_streams", "-show_format", "-of", "json", str(video / filename)]))
                self.assertEqual({stream["codec_name"] for stream in meta["streams"]}, {"h264", "aac"})
                self.assertAlmostEqual(float(meta["format"]["duration"]), 2, delta=0.15)
                stream = next(stream for stream in meta["streams"] if stream["codec_type"] == "video")
                self.assertEqual((stream["width"], stream["height"]), (720, 1280))

if __name__ == "__main__":
    unittest.main()
