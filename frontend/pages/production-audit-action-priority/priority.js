/* Phase 119: explicit, token-gated manual classification. */
const el=id=>document.getElementById(id);
const form=el('priority-filters'), state=el('priority-status'), box=el('priority-actions');
const api='../../../backend/php/api/orchestrator/production_audit_action_priority.php';
let request,writing=false;
function line(parent,tag,value){
 const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;
}
async function load(){
 if(writing)return;
 if(request)request.abort();
 const current=new AbortController();request=current;
 box.replaceChildren();
 const channel=el('priority-channel').value.trim();
 if(!/^[1-9][0-9]{0,14}$/.test(channel)){state.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({channel_id:channel,scope:el('priority-scope').value,priority:el('priority-filter').value,escalated:el('priority-escalated').value,limit:'100'});
 state.textContent='Loading manual actions...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;
  if(!response.ok)throw Error(data.error||'Unable to load');
  if(data.list_truncated)line(box,'p','Showing first 100 matching actions; narrow the filters.');
  if(data.event_history_truncated)line(box,'p','Showing only the latest 500 classification events for these actions.');
  for(const action of data.actions){
   const card=document.createElement('article');card.className='card';
   line(card,'h2','#'+action.id+' · '+action.recommendation_code);
   line(card,'p',action.status+' · '+action.priority+' · '+(Number(action.escalated)?'Escalated':'Not escalated'));
   line(card,'p','Created '+action.created_at+' UTC');
   if(['open','in_progress'].includes(action.status)){
    const priority=document.createElement('select');priority.setAttribute('aria-label','Priority for action '+action.id);
    for(const value of ['low','normal','high','urgent']){const opt=line(priority,'option',value);opt.value=value;opt.selected=value===action.priority;}
    const label=document.createElement('label'), check=document.createElement('input');
    check.type='checkbox';check.checked=Boolean(Number(action.escalated));label.append(check,document.createTextNode(' Escalated'));
    const button=document.createElement('button');button.type='button';button.textContent='Save classification';
    button.addEventListener('click',()=>save(action,priority.value,check.checked,button));
    card.append(priority,label,button);
   }
   const details=document.createElement('details');line(details,'summary','Classification history');
   const events=data.events.filter(e=>String(e.action_id)===String(action.id));
   for(const e of events)line(details,'p',e.recorded_at+' UTC · '+e.previous_priority+' → '+e.new_priority+' · Escalation '+e.previous_escalated+' → '+e.new_escalated+' · '+e.notes);
   if(!events.length)line(details,'p','No events returned for this action.');
   card.append(details);box.append(card);
  }
  if(!data.actions.length)line(box,'p','No matching actions.');
  state.textContent='Loaded manual classifications.';
 }catch(error){if(current===request&&error.name!=='AbortError')state.textContent='Could not load: '+error.message;}
}
async function save(action,priority,escalated,button){
 if(writing)return;
 if(priority===action.priority&&escalated===Boolean(Number(action.escalated))){state.textContent='No change to save.';return;}
 const notes=prompt('Reason for classification change (10–1000 bytes):');
 if(notes===null)return;
 if(new TextEncoder().encode(notes.trim()).length<10||new TextEncoder().encode(notes.trim()).length>1000){state.textContent='Enter a valid reason.';return;}
 if(!confirm('Save manual priority and escalation marker? No external notifications will be sent.'))return;
 const token=prompt('Enter local API write token:');if(!token)return;
 writing=true;button.disabled=true;state.textContent='Saving classification...';
 let saved=false;
 try{
  const response=await fetch(api,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({action_id:String(action.id),expected_revision:String(action.revision),priority,escalated,notes,confirmation:'UPDATE_AUDIT_PRIORITY'}),cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Save failed');saved=true;
 }catch(error){state.textContent='Not saved or outcome unknown: '+error.message+'; refresh before retrying.';}
 finally{writing=false;button.disabled=false;}
 if(saved)await load();
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill)){el('priority-channel').value=prefill;load();}
