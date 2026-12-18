"""Generate one UTF-8 SRT cue per image."""
def _timestamp(seconds: int) -> str:
    hours, remainder = divmod(seconds, 3600)
    minutes, seconds = divmod(remainder, 60)
    return f"{hours:02}:{minutes:02}:{seconds:02},000"

def scene_srt(lines: list[str], duration: int) -> str:
    parts = []
    for index, raw in enumerate(lines):
        line = " ".join(raw.split())
        if line:
            parts.append(f"{len(parts)+1}\n{_timestamp(index*duration)} --> "
                         f"{_timestamp((index+1)*duration)}\n{line}\n")
    return "\n".join(parts)
