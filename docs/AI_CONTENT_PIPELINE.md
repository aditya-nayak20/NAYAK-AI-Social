# AI Content Pipeline — Phase 9

Open `http://localhost/NAYAK_AI_Social/frontend/pages/ai-pipeline/`.

1. Start the local Python FastAPI service on port 8018; configure a working OpenRouter text model and `APP_WRITE_TOKEN` in `config/.env`.
2. Create a project in the Projects page.
3. Select a project, topic, format and language. Generate an AI draft.
4. Review and correct the draft. Edit the voiceover field to contain **only** spoken narration, not the SEO title, description or scene labels.
5. Stage original or licensed images under `storage/images/`, and enter filenames. Add optional caption lines.
6. Click Render Reviewed Video. This calls the existing token-protected FFmpeg renderer, using local Windows voice narration.
7. Copy the output filename to the manual YouTube Upload Queue if you want to upload privately with separate confirmation.

Limitations: The project selector is organizational; this page does not yet persist drafts or jobs against the selected project. It does not generate images, run unattended, schedule uploads or publish content. The OpenRouter draft endpoint currently has no write-token protection, so keep FastAPI strictly bound to loopback and do not expose port 8018 to the network. A working local FFmpeg installation and voice setup are required.
