(() => {
  const form = document.getElementById('render-form');
  const status = document.getElementById('render-status');
  const token = document.getElementById('render-token');
  const download = document.getElementById('render-download');
  const submit = form.querySelector('button[type="submit"]');
  const url = 'http://127.0.0.1:8018/api/video/';
  let filename = '';
  const headers = () => ({'X-App-Token': token.value});
  async function check(response) {
    if (response.ok) return response;
    const failure = await response.json().catch(() => ({}));
    throw new Error(typeof failure.detail === 'string' ? failure.detail : 'Request failed (' + response.status + ')');
  }
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const data = new FormData(form);
    const captions = String(data.get('captions'));
    const payload = {
      images: String(data.get('images')).split(/\r?\n/).map(s => s.trim()).filter(Boolean),
      format: data.get('format'), scene_seconds: Number(data.get('scene_seconds')),
      audio: String(data.get('audio')).trim() || null,
      narration: String(data.get('narration')).trim(), voice_language: data.get('voice_language'),
      captions: captions.trim() ? captions.split(/\r?\n/) : []
    };
    if (!payload.images.length || (payload.captions.length && payload.captions.length !== payload.images.length)) {
      status.textContent = 'Enter image filenames and, if using captions, one caption line per image.';
      return;
    }
    filename = '';
    submit.disabled = download.disabled = true;
    status.textContent = 'Rendering locally. Keep this page open.';
    try {
      const response = await check(await fetch(url + 'render', {
        method: 'POST', headers: {...headers(), 'Content-Type':'application/json'},
        body: JSON.stringify(payload)
      }));
      const {video} = await response.json();
      filename = video.filename;
      status.textContent = 'Ready: ' + filename + ' (' + video.duration_seconds + ' seconds). Not published.';
      download.disabled = false;
    } catch (error) { status.textContent = error.message; }
    finally { submit.disabled = false; }
  });
  download.addEventListener('click', async () => {
    download.disabled = true;
    try {
      const response = await check(await fetch(url + 'download/' + encodeURIComponent(filename), {headers: headers()}));
      const link = document.createElement('a');
      link.href = URL.createObjectURL(await response.blob());
      link.download = filename;
      link.click();
      setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    } catch (error) { status.textContent = error.message; }
    finally { download.disabled = false; }
  });
})();
