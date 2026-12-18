# Phase 40 — Approved Idea to AI Script Pipeline

Import migration 020 after 019. In Analytics, an idea must have an approved parent strategy, individual approval and a converted draft project. The **Start Planner → Script → SEO** button explicitly queues exactly one planner task for that idea, after verifying the channel is not paused and the project has no existing orchestrator tasks.

The existing orchestrator worker processes planner → script → SEO, with script/SEO drafts receiving automatic heuristic quality checks but still requiring manual review. This phase does not auto-start Windows workers, create images, render videos or upload anything. A unique idea-to-run constraint and transaction prevent accidental double starts. Channel AI profile format is respected when configured. All mutations require localhost APP_WRITE_TOKEN.

Run the existing opt-in agent worker or manually invoke run_once.php to process queued tasks. The pipeline is not fully autonomous publishing. No Windows end-to-end tests yet.
