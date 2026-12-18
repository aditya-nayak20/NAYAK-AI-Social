# Phase 65 — YouTube Metadata Editor

The Pipeline Monitor now includes a project-scoped YouTube metadata editor for final-approved, rendered YouTube videos. It loads existing title, description, tags and private preparation status via `project_youtube_metadata.php` and uses the existing token-protected `youtube_preparations.php` to save a draft or mark a preparation ready. Title 3–100 characters, description <=5000 characters, at most 15 comma-separated tags of up to 30 characters each. The server validates these independently. Ready requires an enabled channel and matching OAuth connection record.

All preparations are **private only**. Saving or marking ready does not upload, publish or schedule anything. YouTube OAuth validity and policy compliance require separate verification. No new database migration; requires existing `017_youtube_publishing_preparation.sql`. Windows live testing pending. Development token prompts are not production authentication.
