"""Phase 68: offline API contract regression checks; no API calls or DB writes."""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[2]
API = ROOT / "backend/php/api/orchestrator"
UI = ROOT / "frontend/pages/pipeline-monitor"
CONTRACTS = [
    ("media_approve.php", "video-pipeline.js", "APPROVE_MEDIA", ("job_id",)),
    ("media_render_selected.php", "video-pipeline.js", "RENDER_SELECTED_MEDIA", ("media_job_id",)),
    ("scenes.php", "video-pipeline.js", "PLAN_SCENES", ("task_id",)),
    ("script_to_media.php", "video-pipeline.js", "STAGE_APPROVED_SCRIPT", ("task_id", "use_approved_scenes")),
    ("scene_review.php", "scene-review.js", "REVIEW_SCENE", ("scene_id", "decision", "image_prompt")),
    ("scene_image_enqueue.php", "scene-review.js", "QUEUE_SCENE_IMAGE", ("scene_id",)),
    ("scene_image.php", "scene-review.js", "APPROVE_SCENE_IMAGE", ("scene_id", "action")),
    ("video_reviews.php", "final-video-review.js", "REVIEW_RENDERED_VIDEO", ("media_job_id", "decision", "notes")),
    ("youtube_preparations.php", "youtube-metadata.js", "SAVE_PRIVATE_YOUTUBE_PREPARATION", ("media_job_id", "title", "description", "tags", "ready")),
]
failures = 0
for endpoint, frontend, confirmation, fields in CONTRACTS:
    try:
        server = (API / endpoint).read_text(encoding="utf-8")
        client = (UI / frontend).read_text(encoding="utf-8")
        errors = []
        if confirmation not in server or confirmation not in client:
            errors.append("confirmation mismatch")
        if "require_write_token()" not in server:
            errors.append("missing server write-token gate")
        for field in fields:
            # Static presence check only; not a proof that all branches submit the field.
            if not re.search(r"\b" + re.escape(field) + r"\b", server):
                errors.append("server missing field " + field)
            if not re.search(r"\b" + re.escape(field) + r"\b", client):
                errors.append("client missing field " + field)
        if errors:
            failures += 1
            print("[FAIL]", endpoint, "->", frontend, "; ".join(errors))
        else:
            print("[PASS]", endpoint, "->", frontend)
    except OSError as exc:
        failures += 1
        print("[FAIL]", endpoint, str(exc))
print(f"Contract checks: {len(CONTRACTS) - failures}/{len(CONTRACTS)} passed")
sys.exit(1 if failures else 0)
