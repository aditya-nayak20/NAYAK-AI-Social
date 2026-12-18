# Phase 34 — Upload monitoring and safe reconciliation

Requires migration 018 and a connected YouTube OAuth token. The Production dashboard shows recorded attempts, status, timestamps and video IDs. It can query the Google YouTube API to verify a recorded video ID's owner, privacy, upload and processing status. For an uncertain attempt without a video ID, inspect YouTube Studio manually. You may enter the ID of an existing private video found there; the reconciliation endpoint verifies that it belongs to the expected channel before recording success. Reconciliation never sends video bytes or retries uploads.

The upload error handler now changes 'uploading' to 'uncertain' (previously it incorrectly targeted 'started'). The duplicate upload button was removed.

Do not reset an uncertain attempt merely because the API returned no video. API visibility, permissions and processing delays can differ. Google API verification is on demand, requires a valid token, and can consume quota. Windows/Google integration testing pending.
