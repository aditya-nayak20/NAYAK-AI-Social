# Phase 24 — Optional local AI Image Generation

This phase adds a **manual, reviewed prompt-to-image** endpoint and stages PNG files for the existing FFmpeg video workflow. It does **not** automatically split scripts into scenes or generate images for every scheduled task.

Setup:
1. Pull main and restart FastAPI.
2. Install optional `torch` and `diffusers` into the Python environment using versions compatible with your hardware. They are deliberately excluded from base requirements because model weights and CUDA builds are large.
3. Download a compatible **licensed** local Diffusers text-to-image model into a folder you control. Check commercial use and model license.
4. In the environment used to launch FastAPI set `ENABLE_LOCAL_IMAGE_AI=1` and `LOCAL_IMAGE_MODEL_PATH=C:\\models\\your-diffusers-model` (replace with actual local path). No model is downloaded automatically at runtime.
5. POST local authenticated `backend/php/api/orchestrator/image_generate.php` with `{"prompt":"Original illustration of a desert sunrise, no text or logos","aspect":"shorts","seed":42,"confirmation":"GENERATE_LOCAL_IMAGE"}`. The API returns a staged filename like `ai_....png`.
6. Review the image, then use that filename in the existing approved Script → Media staging form.

Requires substantial RAM/VRAM and compatible model architecture. CPU inference can be very slow; this is not guaranteed to work on low-spec PCs. Model-specific dimensions may need adjustment. Do not generate deceptive impersonations or copyrighted character imitations. No publishing, automatic approvals or remote paid image API calls are enabled. Runtime validation on Windows is pending.
