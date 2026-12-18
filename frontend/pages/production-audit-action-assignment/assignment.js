/* Phase 120: local manual responsibility assignments only. */
const el=id=>document.getElementById(id);
const form=el('assignment-filters'), status=el('assignment-status'), results=el('assignment-results');
const api='../../../backend/php/api/orchestrator/production_audit_action_assignment.php';
let request,writing=false;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function option(select,value,label,selected){const node=line(select,'option',label);node.value=value;node.selected=selected;}
function owner(type,label){return type==='unassigned'?'Unassigned':type==='team'?'Team: '+label:'AI agent: '+label;}
async function load(){
 if(writing)return;
 if(request)request.abort();
 const current=new AbortController();request=current;results.replaceChildren();
 const channel=el('assignment-channel').value.trim();
 if(!/^[1-9][0-9]{0,14}$/.test(channel)){status.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({channel_id:channel,scope:el('assignment-scope').value,owner_type:el('assignment-type').value,limit:'100'});
 status.textContent='Loading assignments...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;
  if(!response.ok)throw Error(data.error||'Unable to load');
  const c=data.counts;
  line(results,'p','Unassigned: '+c.unassigned+' · Team: '+c.team+' · AI agent: '+c.agent);
  line(results,'p','Showing '+data.actions.length+' of '+data.matching+' matching actions'+(data.list_truncated?' (limited).':'.'));
  if(data.event_history_truncated)line(results,'p','Showing only latest 500 assignment events for visible actions.');
  for(const action of data.actions){
   const card=document.createElement('article');card.className='card';
   line(card,'h2','#'+action.id+' · '+action.recommendation_code);
   line(card,'p',action.status+' · '+owner(action.owner_type,action.owner_label));
   if(['open','in_progress'].includes(action.status)){
    const type=document.createElement('select');type.setAttribute('aria-label','Responsibility type for action '+action.id);
    for(const [value,label] of [['unassigned','Unassigned'],['team','Team member'],['agent','AI agent']])option(type,value,label,value===action.owner_type);
    const team=document.createElement('input');team.type='text';team.maxLength=100;team.placeholder='Team member label';team.setAttribute('aria-label','Team member label');team.value=action.owner_type==='team'?action.owner_label:'';
    const agent=document.createElement('select');agent.setAttribute('aria-label','AI agent role');
    for(const value of data.agent_labels)option(agent,value,value,action.owner_type==='agent'&&value===action.owner_label);
    function sync(){team.hidden=type.value!=='team';agent.hidden=type.value!=='agent';}
    type.addEventListener('change',sync);sync();
    const button=document.createElement('button');button.type='button';button.textContent='Save assignment';
    button.addEventListener('click',()=>save(action,type.value,type.value==='team'?team.value.trim():type.value==='agent'?agent.value:'',button));
    card.append(type,team,agent,button);
   }
   const details=document.createElement('details');line(details,'summary','Assignment history');
   const events=data.events.filter(e=>String(e.action_id)===String(action.id));
   for(const e of events)line(details,'p',e.recorded_at+' UTC · '+owner(e.previous_owner_type,e.previous_owner_label)+' → '+owner(e.new_owner_type,e.new_owner_label)+' · '+e.notes);
   if(!events.length)line(details,'p','No assignment events returned.');
   card.append(details);results.append(card);
  }
  if(!data.actions.length)line(results,'p','No matching actions.');
  status.textContent='Assignments loaded.';
 }catch(error){if(current===request&&error.name!=='AbortError')status.textContent='Could not load: '+error.message;}
}
async function save(action,type,label,button){
 if(writing)return;
 if(type==='team'&&(!label||new TextEncoder().encode(label).length>100)){status.textContent='Enter a team label (1–100 bytes).';return;}
 if(type===action.owner_type&&label===action.owner_label){status.textContent='Assignment unchanged.';return;}
 const notes=prompt('Reason for assignment change (10–1000 bytes):');if(notes===null)return;
 const length=new TextEncoder().encode(notes.trim()).length;
 if(length<10||length>1000){status.textContent='Enter a valid reason.';return;}
 if(!confirm('Save manual responsibility? This will not execute an AI job or send a notification.'))return;
 const token=prompt('Enter local API write token:');if(!token)return;
 writing=true;button.disabled=true;status.textContent='Saving assignment...';let saved=false;
 try{
  const response=await fetch(api,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({action_id:String(action.id),expected_revision:String(action.revision),owner_type:type,owner_label:label,notes,confirmation:'UPDATE_AUDIT_ASSIGNMENT'}),cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Save failed');saved=true;
 }catch(error){status.textContent='Not saved or outcome unknown: '+error.message+'; refresh before retrying.';}
 finally{writing=false;button.disabled=false;}
 if(saved)await load();
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill)){el('assignment-channel').value=prefill;load();}
