# Phase 73 — Local Video Render Integration Test

Added `scripts/tests/test_local_video_render.py`. By default it only checks the static Python media-agent route, human review gate, voice synthesis wiring, FFmpeg slideshow wiring, and publishing-disabled response. It does not invoke AI services.

From repository root:

```powershell
python scripts/tests/test_local_video_render.py
# Explicitly run one local render (requires APP_WRITE_TOKEN environment variable):
python scripts/tests/test_local_video_render.py --render
```

The opt-in render test creates an original Pillow test image in local staged storage, submits one approved local request to `/api/agents/media/render` for Windows offline English narration and an FFmpeg MP4, checks the resulting file, and removes its temporary PNG. The rendered MP4 remains in `ai_engine/storage/videos` for inspection. No OpenRouter, database writes, public publishing, or platform upload. Requirements: FastAPI on 127.0.0.1:8018, `APP_WRITE_TOKEN` set in shell and server, Pillow, FFmpeg, and installed English Windows desktop voice. Rendering may take time and use disk/CPU. Do not run if you do not want a local test MP4 created.

This tests the media rendering segment, **not** the complete Script → SEO → scene review → image approval → publishing pipeline. No Windows execution has been performed yet.
