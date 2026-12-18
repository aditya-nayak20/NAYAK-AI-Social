# Phase 25 — Script-to-Scene Planning

Apply migration 012 after migrations 005 and 009.

On an approved Script task, choose **Plan Scenes**. The PHP endpoint `orchestrator/scenes.php` divides its saved draft into up to eight scenes and creates draft image prompts using the topic and channel niche. This is deterministic planning, not an AI image-generation call. Scenes are `pending_review` by default. GET `scenes.php?task_id=123` lists them. POST `scene_review.php` with `{"scene_id":1,"decision":"approved","image_prompt":"...","confirmation":"REVIEW_SCENE"}` approves a scene prompt after human editing. The UI offers the approved prompt for the separate optional local Image Studio.

No images are generated automatically; no media jobs or uploads are triggered. Existing image-generation model configuration and hardware requirements still apply. A script can be planned only once; edits after approval are not yet supported. The algorithm may cut sentences and should be reviewed carefully. Runtime verification pending.
