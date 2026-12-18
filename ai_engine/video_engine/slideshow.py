"""Render an MP4 from locally staged images and optional audio using FFmpeg."""
from pathlib import Path
import json
import shutil
import subprocess
import tempfile

IMAGE_EXTENSIONS = {".png", ".jpg", ".jpeg"}
AUDIO_EXTENSIONS = {".mp3", ".wav", ".m4a"}

def render_slideshow(images: list[Path], output: Path, duration: int = 5,
                     vertical: bool = True, audio: Path | None = None) -> dict:
    if not 1 <= len(images) <= 30:
        raise ValueError("Provide 1 to 30 images")
    if not 2 <= duration <= 30:
        raise ValueError("Each scene duration must be 2 to 30 seconds")
    if shutil.which("ffmpeg") is None:
        raise RuntimeError("FFmpeg not found in PATH")
    for img in images:
        if not img.is_file() or img.suffix.lower() not in IMAGE_EXTENSIONS:
            raise ValueError("Invalid image file")
    if audio is not None and (not audio.is_file() or audio.suffix.lower() not in AUDIO_EXTENSIONS):
        raise ValueError("Invalid audio file")
    output.parent.mkdir(parents=True, exist_ok=True)
    if output.suffix.lower() != ".mp4":
        raise ValueError("Output must be MP4")
    w, h = (720, 1280) if vertical else (1280, 720)
    vf = (f"scale={w}:{h}:force_original_aspect_ratio=decrease,"
          f"pad={w}:{h}:(ow-iw)/2:(oh-ih)/2,setsar=1,format=yuv420p")
    with tempfile.TemporaryDirectory(prefix="nayak_render_") as temp:
        work = Path(temp)
        segments = []
        for i, img in enumerate(images):
            segment = work / f"scene_{i:03d}.mp4"
            cmd = ["ffmpeg", "-hide_banner", "-loglevel", "error", "-nostdin", "-y",
                   "-loop", "1", "-framerate", "25", "-i", str(img), "-t", str(duration),
                   "-vf", vf, "-c:v", "libx264", "-preset", "veryfast", "-crf", "28",
                   "-r", "25", "-pix_fmt", "yuv420p", "-an", str(segment)]
            subprocess.run(cmd, check=True, timeout=180, capture_output=True)
            segments.append(segment)
        concat_file = work / "concat.txt"
        concat_file.write_text("".join(f"file '{p.as_posix()}'\n" for p in segments), encoding="utf-8")
        combined = work / "combined.mp4"
        subprocess.run(["ffmpeg", "-hide_banner", "-loglevel", "error", "-nostdin", "-y",
                        "-f", "concat", "-safe", "0", "-i", str(concat_file),
                        "-c", "copy", str(combined)], check=True, timeout=180, capture_output=True)
        if audio:
            subprocess.run(["ffmpeg", "-hide_banner", "-loglevel", "error", "-nostdin", "-y",
                            "-i", str(combined), "-i", str(audio), "-map", "0:v:0",
                            "-map", "1:a:0", "-c:v", "copy", "-c:a", "aac", "-b:a", "128k",
                            "-af", "apad", "-t", str(duration * len(images)),
                            "-movflags", "+faststart", str(output)],
                           check=True, timeout=180, capture_output=True)
        else:
            shutil.copyfile(combined, output)
    return {"filename": output.name, "duration_seconds": duration * len(images),
            "format": "shorts" if vertical else "long", "size_bytes": output.stat().st_size}
