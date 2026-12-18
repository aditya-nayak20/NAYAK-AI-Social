# Phase 39 — Human strategy review and draft project creation

Import migration 019 after previous migrations. Analytics > Generate AI content strategy > Save strategy draft. A saved draft is pending review. Human reviewers approve or reject the entire strategy, then manually propose an individual original idea title, approve/reject that idea, and explicitly convert an approved idea into a **draft** project. Project creation is transactional and each idea can be converted once.

All write endpoints are localhost-only and require APP_WRITE_TOKEN. AI output is treated as untrusted text. No automatic extraction of titles from free-form AI output; reviewer selects and edits the final idea title. No agent task is queued, no media rendering and no publishing. The UI is not a substitute for content rights and factual review. No Windows integration tests yet.
