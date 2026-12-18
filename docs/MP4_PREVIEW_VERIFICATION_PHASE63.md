# Phase 63 — MP4 Preview and Verification

Pipeline Monitor's Final Video Review now embeds an HTML5 video player for each rendered job and an explicit **Verify MP4 metadata** button.

`video_preview.php` serves only a database-linked rendered MP4 from `ai_engine/storage/videos`, local requests only, validates the filename and canonical file path, rejects symlinks and files over 200 MB, and supports a single HTTP byte range for playback. No public video URL is created.

`video_verify.php` runs local `ffprobe` on the validated MP4 path and returns duration, dimensions, codec, audio presence and a basic validity result. FFprobe must be on the Windows PATH. Metadata validity does not guarantee correct narration, captions or editorial quality: watch the video before final approval.

No new migration. No automatic upload or publishing. Windows XAMPP and browser playback integration tests pending. This local-only preview must not be exposed through a public web server without authentication.
