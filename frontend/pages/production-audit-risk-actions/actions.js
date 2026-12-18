/* Phase 116: token-gated manual review action tracking. */
const actionStatus=document.getElementById('action-status');
const actionResults=document.getElementById('action-results');
const api='../../../backend/php/api/orchestrator/production_audit_risk_actions.php';
function channelId(){const id=document.getElementById('action-channel').value.trim();return /^[1-9][0-9]{0,14}$/.test(id)?id:null;}
async function loadActions(){
 const channel=channelId();if(!channel){actionStatus.textContent='Enter a valid channel ID.';return;}
 actionResults.replaceChildren();actionStatus.textContent='Loading manual actions...';
 try{
  const response=await fetch(api+'?'+new URLSearchParams({channel_id:channel,limit:'100'}),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'History unavailable');
  for(const action of data.actions){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent='#'+action.id+' · '+action.recommendation_code+' · '+action.status;
   const detail=document.createElement('p');detail.textContent='Snapshot: '+action.source_snapshot_id+' · '+action.notes;
   const events=document.createElement('p');events.textContent='Recent changes: '+data.events.filter(e=>String(e.action_id)===String(action.id)).map(e=>e.new_status+' ('+e.recorded_at+' UTC): '+e.notes).join(' | ');
   const select=document.createElement('select');for(const value of ['open','in_progress','completed','dismissed']){const option=document.createElement('option');option.value=value;option.textContent=value;option.selected=value===action.status;select.append(option);}
   const button=document.createElement('button');button.type='button';button.textContent='Update status';button.addEventListener('click',async()=>{if(select.value===action.status)return;const notes=prompt('Explain this status change (10+ characters):');if(!notes)return;await writeAction({operation:'status',action_id:Number(action.id),status:select.value,notes,confirmation:'UPDATE_AUDIT_ACTION'});});
   card.append(title,detail,events,select,button);actionResults.append(card);
  }
  if(!data.actions.length)actionResults.textContent='No manual actions recorded for this channel.';
  actionStatus.textContent='Action history loaded (most recent events only).';
 }catch(error){actionStatus.textContent='Unable to load actions: '+error.message;}
}
async function writeAction(payload){
 if(!confirm('Confirm manual audit action update? This does not change production content.'))return;
 const token=prompt('Enter local API write token:');if(!token)return;
 try{
  const response=await fetch(api,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(payload),cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Update failed');
  await loadActions();
 }catch(error){actionStatus.textContent='Action not saved: '+error.message;}
}
document.getElementById('action-create').addEventListener('click',()=>{
 const channel=channelId();if(!channel){actionStatus.textContent='Enter a valid channel ID.';return;}
 writeAction({operation:'create',channel_id:Number(channel),recommendation_code:document.getElementById('action-code').value,source_snapshot_id:document.getElementById('action-snapshot').value.trim(),notes:document.getElementById('action-notes').value.trim(),confirmation:'CREATE_AUDIT_ACTION'});
});
document.getElementById('action-load').addEventListener('click',loadActions);
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill)){document.getElementById('action-channel').value=prefill;loadActions();}
