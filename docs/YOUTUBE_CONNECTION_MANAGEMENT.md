# YouTube connection management

Requires Phase 5 OAuth setup, database migration 003, PHP cURL/OpenSSL, and the same `TOKEN_ENCRYPTION_KEY` used at connection time.

## Local APIs
All endpoints accept POST JSON `{"channel_id":1}` and require the `X-App-Token` header with the locally configured `APP_WRITE_TOKEN`.

- `backend/php/api/channels/youtube_refresh.php`: exchanges stored refresh token with Google's token endpoint, encrypts and saves the new access token. Never returns tokens to the browser.
- `backend/php/api/channels/youtube_disconnect.php`: deletes stored tokens, disables the local channel connection, and attempts to revoke the Google token. The response reports whether Google revocation was confirmed. If not, manually revoke access in your Google Account security settings.

The Channel Manager exposes Refresh Token and Disconnect actions. Disconnect does not delete the channel record or its projects. These actions do not upload videos or grant publishing permission.

Do not expose the local server publicly. Multi-user authentication and automated publishing are not implemented.
