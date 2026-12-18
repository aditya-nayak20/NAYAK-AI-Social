"""Deterministic review-first content workflow."""
STAGES = ("research", "planner", "script", "storyboard", "voice", "editor", "quality", "seo", "review", "publish")

def plan_job(topic: str, format_type: str) -> dict:
    topic = topic.strip()
    if not topic or len(topic) > 300:
        raise ValueError("Topic must contain 1–300 characters")
    if format_type not in ("shorts", "long"):
        raise ValueError("Format must be shorts or long")
    return {"topic": topic, "format": format_type, "stages": list(STAGES), "status": "awaiting_review", "publishing_enabled": False}
