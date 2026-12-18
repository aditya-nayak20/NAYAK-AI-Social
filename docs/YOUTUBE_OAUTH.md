# YouTube OAuth — connection only

This phase connects a YouTube channel through Google's official OAuth 2.0 authorization-code flow with PKCE and state validation. It requests the `youtube.readonly` scope **only**. It cannot upload videos.

## Setup (local Windows XAMPP)
1. In Google Cloud Console create a project, enable **YouTube Data API v3**, configure the OAuth consent screen, and create a **Web application** OAuth client.
2. Add the exact authorized redirect URI `http://localhost/NAYAK_AI_Social/backend/php/api/channels/youtube_callback.php` in Google Cloud. Google may require test users if the consent app is in testing mode.
3. Import `database/migrations/003_youtube_oauth.sql` into MySQL.
4. In local `config/.env` set:
   - `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` from your OAuth client.
   - `YOUTUBE_REDIRECT_URI=http://localhost/NAYAK_AI_Social/backend/php/api/channels/youtube_callback.php`
   - `TOKEN_ENCRYPTION_KEY` to a base64-encoded **32-byte** random key. Generate using PowerShell: `[Convert]::ToBase64String([byte[]](1..32 | ForEach-Object { Get-Random -Minimum 0 -Maximum 256 }))` (for stronger cryptographic randomness, use PHP `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`).
   - `APP_WRITE_TOKEN` to a strong random secret of 24+ characters.
5. Start XAMPP Apache/MySQL and open `http://localhost/NAYAK_AI_Social/frontend/pages/channels/`. Create a YouTube channel record and use its **Connect YouTube** button.
6. Consent is handled by Google. The callback encrypts the token response with AES-256-GCM before saving to MySQL.

Security: Keep the project accessible only locally. Never commit `config/.env`. Back up the encryption key securely; losing it prevents decryption. Disconnect/revoke, token refresh, multi-user authentication and publishing are not implemented. Google OAuth testing-mode refresh tokens may expire; reconnect if necessary. Avoid connecting production channels until the security review is complete.
