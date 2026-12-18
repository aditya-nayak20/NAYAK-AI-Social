# Phase 14 — Voice and Video Editor Agents

This phase adds an authenticated **review-first media agent endpoint** using the existing local Windows text-to-speech and FFmpeg renderer.

## Requirements

- Windows with a compatible installed desktop speech voice (Hindi or English).
- FFmpeg in PATH, with subtitle filter support for burned-in captions.
- Python FastAPI service listening on 127.0.0.1:8018.
- APP_WRITE_TOKEN configured in local config/.env.
- 1–30 original or licensed images staged in storage/images/.

## Endpoint

POST `http://127.0.0.1:8018/api/agents/media/render` with header `X-App-Token` and JSON:

```json
{
  "narration": "An approved original script.",
  "images": ["scene1.jpg", "scene2.jpg"],
  "captions": ["Opening", "Conclusion"],
  "format": "shorts",
  "language": "en",
  "scene_seconds": 5,
  "reviewed": true
}
```

This runs voice synthesis and video rendering locally, returns the rendered filename and does not upload. Download via the existing token-protected `/api/video/download/{filename}` endpoint.

**Limitations:** This is an API integration of existing voice and editor components, not a background multi-agent worker. The Orchestrator database queue is not yet connected to this endpoint; the human-reviewed input is submitted explicitly. No generative image/video provider, automatic channel publishing or unattended rendering. Long narration must fit the chosen scene duration. Never publish copyrighted or unlicensed media.
