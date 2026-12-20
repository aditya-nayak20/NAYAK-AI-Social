const el = id => document.getElementById(id);
let plans = [], busy = false;
function text(parent, tag, value) {
    const node = document.createElement(tag);
    node.textContent = value; parent.append(node); return node;
}
async function request(body) {
    if (!el('token').value) throw Error('Enter local write token');
    const response = await fetch('../../../backend/php/api/planning/index.php', {
        method:'POST', cache:'no-store',
        headers:{'Content-Type':'application/json','X-App-Token':el('token').value},
        body:JSON.stringify(body)
    });
    const data = await response.json();
    if (!response.ok) throw Error(data.error || 'Request failed');
    return data;
}
async function load() {
    const data = await request({action:'list'});
    plans = data.plans;
    const project = el('project'), selected = project.value;
    project.replaceChildren(new Option('Choose project',''));
    for (const p of data.projects) project.add(new Option(p.title, String(p.id)));
    project.value = selected;
    render();
}
async function perform(fn, reload=true) {
    if (busy) return;
    busy = true; el('status').textContent = 'Working…';
    try {
        const message = await fn();
        if (reload) await load();
        el('status').textContent = message || 'Ready';
    } catch (e) {
        el('status').textContent = e.message;
        if (reload) { try { await load(); } catch (_) {} }
    } finally { busy = false; }
}
function action(card, label, fn) {
    const button = text(card, 'button', label); button.type = 'button';
    button.addEventListener('click', fn);
}
function render() {
    const root = el('plans'); root.replaceChildren();
    const filtered = plans.filter(p => !el('filter').value || p.status === el('filter').value);
    if (!filtered.length) text(root,'p','No matching plans.');
    for (const p of filtered) {
        const card = document.createElement('article'); root.append(card);
        text(card,'h2',p.topic);
        text(card,'p',p.project_title+' · '+p.format_type+' · '+p.language+' · '+p.status+' · Attempts '+p.attempts+'/3');
        if (p.draft) { text(card,'p','Model: '+p.model); text(card,'pre',p.draft); }
        if (p.planner_task_id) text(card,'p','Planner task #'+p.planner_task_id);
        if (Number(p.attempts)<3 && (['pending','failed'].includes(p.status) || (p.status==='generating' && Number(p.lease_expired)===1))) {
            action(card,'Generate / retry brief',()=>{
                if (busy || !confirm('Send this original topic to the configured free AI model?')) return;
                perform(async()=>{ await request({action:'generate',id:p.id,confirmation:'GENERATE_EDITORIAL'}); return 'Draft ready for review.'; });
            });
        }
        if (p.status==='review') for (const decision of ['approved','rejected']) {
            action(card,decision==='approved'?'Approve & queue topic':'Reject',()=>{
                if (busy || !confirm(decision==='approved'?'I reviewed accuracy and originality. Queue this topic for the existing planner? This does not publish.':'Reject this brief without queueing?')) return;
                perform(async()=>{await request({action:'review',id:p.id,decision,confirmation:'REVIEW_EDITORIAL'});return 'Decision saved.';});
            });
        }
        action(card,'History',()=>perform(async()=>{
            const data=await request({action:'history',id:p.id});
            card.querySelector('.history')?.remove();
            const history=text(card,'pre',data.events.map(e=>e.created_at+' · '+e.event_type+' · '+e.detail).join('\n'));
            history.className='history';return 'History loaded.';
        },false));
    }
}
el('refresh').addEventListener('click',()=>perform(load,false));
el('filter').addEventListener('change',render);
el('create').addEventListener('submit',event=>{
    event.preventDefault();
    perform(async()=>{
        const result=await request({action:'create',project_id:el('project').value,topic:el('topic').value,format:el('format').value,language:el('language').value});
        return result.existing?'Topic already reserved (#'+result.id+').':'Topic reserved (#'+result.id+'). Generate a brief next.';
    });
});
