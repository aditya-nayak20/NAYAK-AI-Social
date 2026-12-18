# Local MP4 rendering (Phase 3)

This is a **local slideshow renderer**, not a generative text-to-video model.

1. Install FFmpeg and ensure `ffmpeg -version` works in PowerShell.
2. Place original/licensed JPG or PNG files into `storage/images/`. Optionally place MP3/WAV/M4A into `storage/audio/`.
3. In local `config/.env`, set `APP_WRITE_TOKEN` to a random secret at least 24 characters long.
4. Start the FastAPI service via `scripts/start.ps1`.
5. Send a POST to `http://127.0.0.1:8018/api/video/render` with header `X-App-Token` and JSON body:

```json
{"images":["scene1.jpg","scene2.png"],"audio":"voice.mp3","format":"shorts","scene_seconds":5}
```

The response provides the rendered filename in `storage/videos/`. The service accepts staged filenames only, not arbitrary paths. Max 30 images, max 25 MB per input, 720x1280 for Shorts or 1280x720 landscape.

No platform publishing, AI image generation, TTS or subtitles are included yet. Keep FastAPI bound to 127.0.0.1 and do not expose it publicly.
