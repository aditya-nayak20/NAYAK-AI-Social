# Local MP4 rendering (Phase 4)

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

## Video Studio workflow

1. Open the Video Studio page from XAMPP at `http://localhost/NAYAK_AI_Social/frontend/pages/video-studio/`. Start FastAPI with `scripts/start.ps1`.
2. Under **Render Local MP4**, enter staged filenames in scene order, one per line. Choose vertical or landscape, and seconds per scene.
3. Add an optional staged recording **or** paste narration and choose Hindi or English. Offline narration uses Windows PowerShell and an installed, enabled Windows desktop voice in that language. If no such voice is available, use a recorded WAV. Generated narration must fit the planned video length. Staged recordings retain Phase 3 behavior: audio is padded/trimmed to the video length.
4. Optional captions: enter one line per image, in the same order. The FFmpeg build needs the `subtitles` filter (libass); install a Hindi-capable font such as Nirmala UI for Hindi text. Captions are burned into the exported MP4.
5. Enter your local `APP_WRITE_TOKEN` and choose **Render MP4**, then **Download MP4**. The browser does not save the token or send it to third parties. No publishing credentials are needed.

Optional JSON fields: `narration` (up to 3000 characters), `voice_language` (`hi` or `en`), `captions` (one line per scene, max 180 characters each). MP4 downloads are token-protected. The render endpoint processes one render at a time. No social publishing or generated visuals.

Keep Apache and FastAPI local. Ensure Apache honors `Require all denied` for `config/` and `storage/`; the sample config URL and direct media URLs should return 403. Keep real secrets outside public document roots if deploying, and do not deploy this starter publicly.
