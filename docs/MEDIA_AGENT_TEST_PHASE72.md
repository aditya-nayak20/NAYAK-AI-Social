# Phase 72 — Voice and Image Agent Tests

Added `scripts/tests/test_media_agents.py`. **Default run is static/read-only** and checks media agent approval/token gates, optional image AI switch, Windows voice implementation and render staging controls. It is included in `scripts/windows/audit-integration.ps1` without generation flags.

From project root:

```powershell
python scripts/tests/test_media_agents.py
python scripts/tests/test_media_agents.py --voice
python scripts/tests/test_media_agents.py --image
```

`--voice` runs a short **English** offline Windows TTS test and verifies a temporary WAV, then removes it. It requires a compatible installed Windows desktop voice. `--image` sends an authenticated, human-reviewed test prompt to the local FastAPI image endpoint. It requires `APP_WRITE_TOKEN` in the shell, `ENABLE_LOCAL_IMAGE_AI=1` in FastAPI, local licensed Diffusers model, optional torch/diffusers and sufficient compute; it can be slow and leaves a staged PNG for review. No OpenRouter calls, database changes, rendering or uploads are performed by this script. Running the optional tests may consume local CPU/GPU resources. No Windows live test has been executed yet.
