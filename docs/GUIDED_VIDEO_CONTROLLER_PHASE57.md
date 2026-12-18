# Phase 57 — Guided Video Production Controller

The existing project inspector now returns `next_action` and displays the next suggested production step with its reason. Supported checkpoints: channel setup, script drafting, script review, scene planning/review, image generation/review, media staging/approval, render and final review.

**Safety:** Guidance is read-only. It never executes a write endpoint or bypasses human review, and does not publish. The UI links to the existing Orchestrator for manual actions. The recommendation uses the latest Script task and media job; operators should verify actual state before acting. No migration or new background worker. Windows integration tests pending.
