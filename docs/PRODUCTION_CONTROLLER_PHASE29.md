# Phase 29 — Production Queue Controller

Import migration 015 after 014. Pull main.

The Production Manager now offers channel-level **Pause/Resume Scene Image Claims**. This only prevents the **scene image worker** from starting additional queued images for that channel; it does not pause the Planner/Script/SEO agent worker, content scheduler, running image inference, or uploads (uploads remain disabled). Unassigned projects are not controlled by channel pause.

Failed scene image jobs may be explicitly retried at most 3 total attempts after checking logs; retries are never automatic. The production status API reports scene-worker heartbeats and stale running-image reservations older than 20 minutes. A stale marker is only an alert; do not reset it while generation may still be running.

Worker heartbeat is recorded in the existing CLI worker. Scheduled-task execution still requires explicit installation from Phase 27. No platform publishing, auto-approval or rendering is enabled. Windows end-to-end testing pending.
