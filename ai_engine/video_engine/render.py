"""Local FFmpeg slideshow renderer, no paid video API required."""
from pathlib import Path
import subprocess

def render_still(image: str, output: str, duration: int = 10, vertical: bool = True) -> str:
    if not 1 <= duration <= 180:
        raise ValueError("Duration must be between 1 and 180 seconds")
    src, dst = Path(image).resolve(), Path(output).resolve()
    if not src.is_file() or src.suffix.lower() not in (".png", ".jpg", ".jpeg"):
        raise ValueError("Input must be an existing image")
    if dst.suffix.lower() != ".mp4":
        raise ValueError("Output must be .mp4")
    dst.parent.mkdir(parents=True, exist_ok=True)
    width, height = (1080, 1920) if vertical else (1920, 1080)
    vf = f"scale={width}:{height}:force_original_aspect_ratio=decrease,pad={width}:{height}:(ow-iw)/2:(oh-ih)/2,format=yuv420p"
    subprocess.run(["ffmpeg", "-nostdin", "-y", "-loop", "1", "-framerate", "25", "-i", str(src), "-t", str(duration),
        "-vf", vf, "-c:v", "libx264", "-pix_fmt", "yuv420p", "-movflags", "+faststart", str(dst)], check=True, timeout=600)
    return str(dst)
