/* Phase 125: local deterministic recommendations, no automatic remediation. */
const el=id=>document.getElementById(id);
const form=el('recommendation-filters'), message=el('recommendation-message'), note=el('recommendation-note'), summary=el('recommendation-summary'), results=el('recommendation-results'), workload=el('recommendation-workload');
const api='../../../backend/php/api/orchestrator/production_audit_action_recommendations.php';
const labels={pending:'Pending actions',overdue:'Overdue',urgent:'Urgent',escalated:'Escalated',due_soon:'Due soon',unassigned:'Unassigned',unscheduled:'No deadline'};
let request;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function link(parent,label,page,channel){const a=line(parent,'a',label);a.href='../'+page+'/?channel_id='+encodeURIComponent(channel);}
const editor={overdue:['Review deadline','production-audit-action-deadline'],due_soon:['Review deadline','production-audit-action-deadline'],unscheduled:['Review deadline','production-audit-action-deadline'],urgent:['Review priority','production-audit-action-priority'],escalated:['Review escalation','production-audit-action-priority'],unassigned:['Review responsibility','production-audit-action-assignment']};
async function load(){
 if(request)request.abort();
 const current=new AbortController();request=current;summary.replaceChildren();results.replaceChildren();workload.replaceChildren();note.textContent='';
 const channel=el('recommendation-channel').value.trim();
 if(channel&&!/^[1-9][0-9]{0,14}$/.test(channel)){message.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({sample_limit:el('recommendation-limit').value});if(channel)params.set('channel_id',channel);
 message.textContent='Loading recommendations...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;if(!response.ok)throw Error(data.error||'Recommendations unavailable');
  note.textContent='Snapshot '+data.as_of_utc+' UTC. '+data.note;
  for(const [key,value] of Object.entries(data.counts)){const card=document.createElement('section');card.className='management-panel';line(card,'h3',labels[key]||key);line(card,'p',String(value)).className='management-number';summary.append(card);}
  for(const rec of data.recommendations){
   const card=document.createElement('article');card.className='management-action';
   if(rec.level==='review_first')card.classList.add('management-urgent');
   line(card,'h3',rec.title+' · '+rec.count);
   line(card,'p',rec.level==='review_first'?'Review first':'Review next');line(card,'p',rec.suggestion);
   line(card,'p','Showing '+rec.samples.length+' of '+rec.count+' matching actions'+(rec.samples_truncated?' (limited).':'.'));
   const list=document.createElement('ul');
   for(const action of rec.samples){const item=document.createElement('li');line(item,'p','#'+action.id+' · '+action.channel_name+' · '+action.recommendation_code);const target=editor[rec.code];if(target)link(item,target[0],target[1],action.channel_id);list.append(item);}
   card.append(list);results.append(card);
  }
  if(!data.recommendations.length)line(results,'p','No review suggestions matched the current rules.');
  const w=data.workload;
  line(workload,'p',w.assigned_pending+' assigned pending actions across '+w.label_groups+' responsibility labels.');
  if(w.top_share_percent!==null)line(workload,'p','Largest label share: '+w.top_share_percent+'% of assigned pending actions.');
  if(w.concentration_hint)line(workload,'p','Review concentration: '+w.suggestion);
  if(w.groups_truncated)line(workload,'p','Only the 10 largest label groups are shown.');
  const list=document.createElement('ul');
  for(const group of w.top_groups)line(list,'li',group.owner_type+': '+group.owner_label+' · '+group.pending+' pending');
  workload.append(list);
  message.textContent='Recommendations ready for manual review.';
 }catch(error){if(current===request&&error.name!=='AbortError')message.textContent='Could not load: '+error.message;}
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill))el('recommendation-channel').value=prefill;
load();
