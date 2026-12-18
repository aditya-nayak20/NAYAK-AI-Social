"""Offline Windows narration using a locally installed System.Speech voice."""
from pathlib import Path
import os
import shutil
import subprocess

def synthesize(text: str, language: str, work: Path) -> Path:
    if os.name != "nt" or not (powershell := shutil.which("powershell.exe")):
        raise ValueError("Offline text-to-speech requires Windows PowerShell. Choose recorded audio instead.")
    source, output = work / "narration.txt", work / "narration.wav"
    source.write_text(text, encoding="utf-8")
    script = Path(__file__).with_name("voice_windows.ps1")
    run = subprocess.run(
        [powershell, "-NoProfile", "-NonInteractive", "-File", str(script),
         "-InputPath", str(source), "-OutputPath", str(output), "-Language", language],
        capture_output=True, timeout=60, check=False,
    )
    if run.returncode == 3:
        raise ValueError(f"No installed Windows {language} desktop voice. Install one or select recorded audio.")
    if run.returncode or not output.is_file():
        raise RuntimeError("Windows narration failed. Check the installed desktop voice.")
    return output
