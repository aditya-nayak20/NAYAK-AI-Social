# Phase 32 — YouTube publishing preparation (no upload)

Apply migration 017 after 016. Open Production Manager and find **YouTube Publishing Preparation**. Only videos with final human approval and a YouTube project channel appear. Enter title (3–100 characters), description (up to 5000 characters), and up to 15 tags. Save a draft, or mark **Ready for Manual Private Upload** after confirming the matching channel is connected in the existing OAuth table. Privacy is always private.

**Ready does not upload**. The existing YouTube OAuth connection may be read-only; connecting it does not guarantee upload scope. No new upload endpoint, upload permissions, or automatic publishing were introduced in this phase. The actual private upload will require separate scope verification, explicit confirmation and safe channel identity checks in a future phase. This avoids treating a saved metadata draft as permission to publish.

The stored token is never returned to the browser. This local-only API must not be exposed to public networks. End-to-end Windows tests pending.
