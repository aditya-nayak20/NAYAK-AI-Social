# Phase 16 — Channel AI Profiles

Import `database/migrations/007_channel_ai_profiles.sql` in MySQL. Start XAMPP and open Channel Manager at `http://localhost/NAYAK_AI_Social/frontend/pages/channels/`.

Each channel can save its own niche, content language, video format, voice language, scene duration and content instructions. API: GET `channels/ai_profile.php?channel_id=ID`; POST `channels/ai_profile.php` with JSON and local `X-App-Token`.

This phase stores configuration only. Existing Planner/Script/SEO and media queues do not yet automatically consume these profiles. Rajasthani content language does not imply an installed Rajasthani Windows voice; choose a supported Hindi/English desktop voice. Content instructions are untrusted user inputs, never authorization for uploads or other privileged actions.

No automatic generation, scheduling or publishing is enabled by saving a profile.
