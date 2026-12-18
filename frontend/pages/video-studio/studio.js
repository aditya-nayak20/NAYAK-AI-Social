const form = document.getElementById('form');
const output = document.getElementById('result');
const status = document.getElementById('status');
const copy = document.getElementById('copy');
let action = 'plan';
for (const button of form.querySelectorAll('button[data-action]')) {
  button.addEventListener('click', () => { action = button.dataset.action; });
}
form.addEventListener('submit', async (event) => {
  event.preventDefault();
  const data = new FormData(form);
  const payload = {topic: String(data.get('topic') || '').trim(), format: String(data.get('format')), language: String(data.get('language'))};
  if (!payload.topic) return;
  const buttons = [...form.querySelectorAll('button')];
  buttons.forEach(button => button.disabled = true);
  copy.disabled = true;
  status.textContent = action === 'draft' ? 'Generating draft (this may take a minute)...' : 'Preparing plan...';
  output.textContent = '';
  try {
    const response = await fetch('http://127.0.0.1:8018/api/' + action, {
      method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload),
      signal: AbortSignal.timeout(110000)
    });
    const result = await response.json();
    if (!response.ok) throw new Error(typeof result.detail === 'string' ? result.detail : 'Request failed (' + response.status + ')');
    output.textContent = action === 'draft' ? String(result.draft?.text || 'Empty AI response') : JSON.stringify(result, null, 2);
    status.textContent = action === 'draft' ? 'Draft ready — review facts and copyright before use.' : 'Plan ready — awaiting review.';
    copy.disabled = false;
  } catch (error) {
    status.textContent = 'Could not complete request.';
    output.textContent = String(error.message || error) + '\nCheck local FastAPI, config/.env and free model availability.';
  } finally {
    buttons.forEach(button => button.disabled = false);
  }
});
copy.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(output.textContent); status.textContent = 'Result copied.'; }
  catch { status.textContent = 'Copy failed. Select the result and copy manually.'; }
});
