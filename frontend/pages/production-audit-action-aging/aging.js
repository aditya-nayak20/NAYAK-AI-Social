/* Phase 118: read-only monitor, safe text rendering. */
const el=id=>document.getElementById(id);
const form=el('aging-filters'), state=el('aging-status'), summary=el('aging-summary'), actions=el('aging-actions');
let request;
function line(parent,tag,value){
 const item=document.createElement(tag);item.textContent=value;parent.append(item);return item;
}
async function refresh(){
 if(request)request.abort();
 const current=new AbortController();request=current;
 summary.replaceChildren();actions.replaceChildren();
 const channel=el('aging-channel').value.trim();
 if(!form.checkValidity()||(channel&&!/^[1-9][0-9]{0,14}$/.test(channel))){state.textContent='Enter valid filters.';return;}
 const params=new URLSearchParams({status:el('aging-state').value,view:el('aging-view').value,overdue_hours:el('aging-hours').value,limit:el('aging-limit').value});
 if(channel)params.set('channel_id',channel);
 state.textContent='Loading pending audit actions...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_action_aging.php?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();
  if(current!==request)return;
  if(!response.ok)throw Error(data.error||'Monitor unavailable');
  const s=data.summary;
  line(summary,'h2','Pending: '+s.pending+' · Overdue: '+s.overdue+' · Within threshold: '+s.not_overdue);
  line(summary,'p','Under 24h: '+s.under_24h+' · 24–72h: '+s.age_24_72h+' · 72–168h: '+s.age_72_168h+' · 168h+: '+s.age_168h_plus);
  line(summary,'p','Threshold: '+data.filters.overdue_hours+' hours · As of '+data.as_of_utc+' UTC');
  if(s.future_timestamps)line(summary,'p','Warning: '+s.future_timestamps+' future creation timestamps; displayed age is clamped to zero.');
  line(summary,'p',data.note);
  line(actions,'p','Showing '+data.actions.length+' of '+data.matching+' matching actions'+(data.list_truncated?' (limited).':'.'));
  for(const action of data.actions){
   const card=document.createElement('article');card.className='card';
   line(card,'h3','#'+action.id+' · '+action.channel_name+' · '+action.status);
   line(card,'p',(action.overdue?'Overdue':'Within threshold')+' · '+action.age_hours+' hours old');
   line(card,'p',action.recommendation_code);
   line(card,'p','Created '+action.created_at+' UTC · Updated '+action.updated_at+' UTC');
   const link=line(card,'a','Open manual tracker');link.href='../production-audit-risk-actions/?channel_id='+encodeURIComponent(action.channel_id);
   actions.append(card);
  }
  if(!data.actions.length)line(actions,'p','No matching pending actions.');
  state.textContent='Read-only monitor loaded.';
 }catch(error){if(current===request&&error.name!=='AbortError')state.textContent='Could not load monitor: '+error.message;}
}
form.addEventListener('submit',event=>{event.preventDefault();refresh();});
refresh();
