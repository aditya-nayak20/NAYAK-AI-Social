# Phase 37 — YouTube Performance Advisor (read-only)

The Analytics Dashboard offers **Analyze content performance** per connected YouTube channel. The server verifies Google OAuth identity and examines up to 25 locally tracked, confirmed **public** YouTube uploads with available view counts. It ranks the small sample by lifetime views and suggests original follow-up topic directions based on up to three highest-viewed titles, when at least three public videos are available.

This is a **deterministic heuristic**, not an LLM-powered AI agent, causal analysis, or guaranteed growth forecast. Private/unlisted videos are excluded because their engagement is not comparable to public discovery. Video age, impressions, CTR, retention, watch time and channel history are not normalized. No database migration, no OpenRouter calls, no auto-created tasks, and no uploads. Google OAuth may need refresh. Windows/Google integration tests pending.
