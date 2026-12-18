# Channel and project records

This phase adds a browser UI to create **local channel records** and **draft content projects**. It does not connect YouTube, Facebook or Instagram accounts.

## Setup
1. Start Apache and MySQL in XAMPP.
2. Import `database/schema.sql` in phpMyAdmin.
3. Copy `config/.env.example` to `config/.env` and set a unique random `APP_WRITE_TOKEN` of at least 24 characters.
4. Open `http://localhost/NAYAK_AI_Social/frontend/pages/channels/`.
5. Add a channel record with the local write token.
6. Open `http://localhost/NAYAK_AI_Social/frontend/pages/projects/` and create a draft project.

The token is entered for each write operation and is not saved in localStorage. Never publish the token or expose the PHP APIs publicly. Account OAuth and automated publishing require additional implementation.
