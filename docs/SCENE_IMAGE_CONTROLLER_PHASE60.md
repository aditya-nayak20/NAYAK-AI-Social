# Phase 60 — Scene Image Generation Controller

The Pipeline Monitor's Scene Review section now shows image and image-queue statuses. For **approved scenes with no existing image or queue record**, the operator can explicitly queue image generation through `scene_image_enqueue.php` using a confirmation and local `APP_WRITE_TOKEN`. The existing opt-in Windows Scene Image Worker processes queued items if installed and running; the browser action alone does not generate an image.

For images in `generated` status, the operator can explicitly approve through `scene_image.php` with `action=approve` and `confirmation=APPROVE_SCENE_IMAGE`. No bulk approval or automatic publishing. Queue `failed` states are visible; retries require the separate guarded retry endpoint. The image model must be installed and enabled for actual generation. Phase 25–27 database migrations and background worker configuration are prerequisites. No new migration in Phase 60. Windows tests pending.
