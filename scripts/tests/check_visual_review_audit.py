"""Phase 108 visual review audit structural checks."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[2]
migration=(root/"database/migrations/031_visual_review_audit.sql").read_text()
scene=(root/"backend/php/api/orchestrator/scene_review.php").read_text()
image=(root/"backend/php/api/orchestrator/scene_image.php").read_text()
audit=(root/"backend/php/api/orchestrator/unified_production_audit.php").read_text()
checks={
 "Audit migration":"CREATE TABLE IF NOT EXISTS orchestrator_visual_review_audit" in migration,
 "Audit timestamp":"recorded_at TIMESTAMP" in migration,
 "Scene atomic transaction":"$pdo->beginTransaction()" in scene and "$pdo->commit()" in scene and "['scene',$id,$decision]" in scene,
 "Scene rollback":"$pdo->rollBack()" in scene,
 "Image atomic audit":"['image',$id,'approved']" in image and "$pdo->commit()" in image,
 "Unified audit reads new records":"orchestrator_visual_review_audit a" in audit and "a.recorded_at AS event_time" in audit,
 "No backfill":"INSERT INTO orchestrator_visual_review_audit" not in migration,
}
for name,ok in checks.items():print(("[PASS] " if ok else "[FAIL] ")+name)
sys.exit(0 if all(checks.values()) else 1)
