# Phase 35 — YouTube Channel Analytics

The new `frontend/pages/analytics/` dashboard reads connected YouTube channel statistics from the YouTube Data API, using the existing encrypted OAuth connection. The server verifies that the authenticated Google channel matches the local channel. Displays subscriber count (unless hidden), lifetime channel views, video count and up to ten locally tracked private-upload attempts per channel.

No new migration. Missing or inaccessible data is shown as unavailable, not zero. The endpoint does not request YouTube Analytics API scopes and **does not provide** daily trends, watch time, revenue, per-video likes/comments or cross-platform analytics. Those need separate permissions and API implementation. OAuth access tokens may expire; refresh via Channel Manager.

Only localhost GET access. No automatic uploads, no token exposure to the frontend. Google/Windows end-to-end testing pending.
