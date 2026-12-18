/* Phase 121: manual UTC deadlines and on-demand reminder indicators. */
const el=id=>document.getElementById(id);
const form=el('deadline-filters'), message=el('deadline-status'), results=el('deadline-results');
const api='../../../backend/php/api/orchestrator/production_audit_action_deadline.php';
const labels={unscheduled:'No deadline',scheduled:'Scheduled',due_soon:'Due soon',overdue:'Overdue',closed:'Closed'};
let request,writing=false;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function dueLabel(value){return value?value+' UTC':'No deadline';}
function inputLabel(parent,text,input){const label=line(parent,'label',text);label.append(input);}
async function load(){
 if(writing)return;
 if(request)request.abort();
 const current=new AbortController();request=current;results.replaceChildren();
 const channel=el('deadline-channel').value.trim();
 if(!/^[1-9][0-9]{0,14}$/.test(channel)){message.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({channel_id:channel,scope:el('deadline-scope').value,state:el('deadline-state').value,limit:'100'});
 message.textContent='Loading deadlines...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;if(!response.ok)throw Error(data.error||'Unable to load');
  line(results,'p',Object.keys(labels).map(key=>labels[key]+': '+data.counts[key]).join(' · '));
  line(results,'p','As of '+data.as_of_utc+' UTC. Showing '+data.actions.length+' of '+data.matching+' matching actions'+(data.list_truncated?' (limited).':'.'));
  if(data.event_history_truncated)line(results,'p','Showing only latest 500 deadline events for visible actions.');
  for(const action of data.actions){
   const card=document.createElement('article');card.className='card';
   line(card,'h2','#'+action.id+' · '+action.recommendation_code);
   line(card,'p',action.status+' · '+labels[action.deadline_state]+' · '+dueLabel(action.due_at));
   line(card,'p','Advance reminder: '+(Number(action.reminder_hours)?action.reminder_hours+' hours':'Off'));
   if(['open','in_progress'].includes(action.status)){
    const due=document.createElement('input');due.type='datetime-local';due.min='2000-01-01T00:00';due.max='2100-12-31T23:59';due.step='60';due.value=action.due_at?action.due_at.replace(' ','T').slice(0,16):'';
    const hours=document.createElement('input');hours.type='number';hours.min='0';hours.max='720';hours.step='1';hours.required=true;hours.value=String(action.reminder_hours);
    function sync(){hours.disabled=!due.value;if(!due.value)hours.value='0';}
    due.addEventListener('change',sync);sync();
    inputLabel(card,'Due date/time (UTC; empty clears)',due);inputLabel(card,'Reminder lead hours (0 = off)',hours);
    const button=document.createElement('button');button.type='button';button.textContent='Save deadline';
    button.addEventListener('click',()=>{if(!due.checkValidity()||!hours.checkValidity()){message.textContent='Enter a valid UTC date and lead time.';return;}save(action,due.value||null,Number(hours.value),button);});
    card.append(button);
   }
   const details=document.createElement('details');line(details,'summary','Deadline history');
   const events=data.events.filter(e=>String(e.action_id)===String(action.id));
   for(const e of events)line(details,'p',e.recorded_at+' UTC · '+dueLabel(e.previous_due_at)+' → '+dueLabel(e.new_due_at)+' · Lead '+e.previous_reminder_hours+' → '+e.new_reminder_hours+' hours · '+e.notes);
   if(!events.length)line(details,'p','No deadline events returned.');
   card.append(details);results.append(card);
  }
  if(!data.actions.length)line(results,'p','No matching actions.');
  message.textContent='Deadline indicators loaded.';
 }catch(error){if(current===request&&error.name!=='AbortError')message.textContent='Could not load: '+error.message;}
}
async function save(action,due,hours,button){
 if(writing)return;
 const old=action.due_at?action.due_at.replace(' ','T').slice(0,16):null;
 if(due===old&&hours===Number(action.reminder_hours)){message.textContent='Deadline unchanged.';return;}
 const notes=prompt('Reason for deadline change (10–1000 bytes):');if(notes===null)return;
 const length=new TextEncoder().encode(notes.trim()).length;if(length<10||length>1000){message.textContent='Enter a valid reason.';return;}
 if(!confirm('Save or clear this UTC deadline? No external notification will be sent.'))return;
 const token=prompt('Enter local API write token:');if(!token)return;
 writing=true;button.disabled=true;message.textContent='Saving deadline...';let saved=false;
 try{
  const response=await fetch(api,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({action_id:String(action.id),expected_revision:String(action.revision),due_at:due,reminder_hours:hours,notes,confirmation:'UPDATE_AUDIT_DEADLINE'}),cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Save failed');saved=true;
 }catch(error){message.textContent='Not saved or outcome unknown: '+error.message+'; refresh before retrying.';}
 finally{writing=false;button.disabled=false;}
 if(saved)await load();
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill)){el('deadline-channel').value=prefill;load();}
