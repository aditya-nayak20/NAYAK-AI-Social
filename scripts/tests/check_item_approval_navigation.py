"""Phase 103 static item-level approval navigation regression."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
scene=(root/"frontend/pages/pipeline-monitor/scene-review.js").read_text()
video=(root/"frontend/pages/pipeline-monitor/final-video-review.js").read_text()
inspect=(root/"frontend/pages/pipeline-monitor/video-pipeline.js").read_text()
link=(root/"frontend/pages/pipeline-monitor/approval-deeplink.js").read_text()
checks={
 "Scene card tagged":"card.dataset.reviewSceneId=String(scene.id)" in scene,
 "Video card tagged":"panel.dataset.reviewVideoId=String(video.media_job_id)" in video,
 "Highlight after inspection":"highlightRequestedApprovalItem(data)" in inspect,
 "Safe numeric IDs":"Number.isSafeInteger(Number(value))" in link,
 "Project match":"String(data.project.id)!==context.project" in link,
 "Exact item match":"node.dataset.reviewSceneId===context.item" in link and "node.dataset.reviewVideoId===context.item" in link,
 "Manual inspection remains":"Click Inspect video pipeline" in link,
 "No automatic decision":"fetch(" not in link and "inspect.click()" not in link,
 "Missing item handled":"is not in the rendered review panels" in link,
}
for k,v in checks.items():print(("[PASS] " if v else "[FAIL] ")+k)
sys.exit(0 if all(checks.values()) else 1)
