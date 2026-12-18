/* Phase 122: unified read-only overview with links to guarded manual editors. */
const el=id=>document.getElementById(id);
const form=el('management-filters'), message=el('management-message'), summary=el('management-summary'), results=el('management-results'), note=el('management-note');
const api='../../../backend/php/api/orchestrator/production_audit_action_management.php';
const titles={open:'Open',in_progress:'In progress',completed:'Completed',dismissed:'Dismissed',low:'Low',normal:'Normal',high:'High',urgent:'Urgent',unassigned:'Unassigned',team:'Team',agent:'AI agent',unscheduled:'No deadline',scheduled:'Scheduled',due_soon:'Due soon',overdue:'Overdue',closed:'Closed'};
let request;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function panel(title,counts){
 const card=document.createElement('section');card.className='management-panel';
 line(card,'h3',title);for(const [key,count] of Object.entries(counts))line(card,'p',(titles[key]||key)+': '+count);summary.append(card);return card;
}
function link(parent,label,page,channel){
 const a=line(parent,'a',label);a.href='../'+page+'/?channel_id='+encodeURIComponent(channel);
}
async function load(){
 if(request)request.abort();
 const current=new AbortController();request=current;
 summary.replaceChildren();results.replaceChildren();note.textContent='';
 const channel=el('management-channel').value.trim();
 if(channel&&!/^[1-9][0-9]{0,14}$/.test(channel)){message.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({status:el('management-status').value,priority:el('management-priority').value,owner_type:el('management-owner').value,deadline_state:el('management-deadline').value,escalated:el('management-escalated').value,limit:el('management-limit').value});
 if(channel)params.set('channel_id',channel);
 message.textContent='Loading management overview...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;if(!response.ok)throw Error(data.error||'Unable to load');
  const s=data.summary;const overview=panel('Matching actions',{'Pending':s.status.open+s.status.in_progress,'Pending escalations':s.pending_escalated,'Total escalation markers':s.escalated});
  line(overview,'p',String(s.total)).className='management-number';
  panel('Progress',s.status);panel('Priorities',s.priority);panel('Responsibility',s.owner_type);panel('Deadlines',s.deadline_state);
  note.textContent='As of '+data.as_of_utc+' UTC. Exact counts apply to all selected filters. '+data.note;
  line(results,'p','Showing '+data.actions.length+' of '+s.total+' matching actions'+(data.list_truncated?' (limited).':'.'));
  for(const action of data.actions){
   const card=document.createElement('article');card.className='management-action';
   if(['open','in_progress'].includes(action.status)&&(action.deadline_state==='overdue'||action.escalated||action.priority==='urgent'))card.classList.add('management-urgent');
   line(card,'h3','#'+action.id+' · '+action.recommendation_code);
   line(card,'p',action.channel_name+' (#'+action.channel_id+')');
   const meta=document.createElement('div');meta.className='management-meta';
   line(meta,'p','Status: '+titles[action.status]);line(meta,'p','Priority: '+titles[action.priority]);
   line(meta,'p','Escalation: '+(action.escalated?'Marked':'Not marked'));
   line(meta,'p','Owner: '+titles[action.owner_type]+(action.owner_label?' · '+action.owner_label:''));
   line(meta,'p','Deadline: '+titles[action.deadline_state]+(action.due_at?' · '+action.due_at+' UTC':''));
   line(meta,'p','Advance reminder: '+(Number(action.reminder_hours)?action.reminder_hours+' hours':'Off'));
   card.append(meta);line(card,'p','Created: '+action.created_at+' · Tracker updated: '+action.updated_at);
   const links=document.createElement('div');links.className='management-links';
   link(links,'Status tracker','production-audit-risk-actions',action.channel_id);
   link(links,'Priority / escalation','production-audit-action-priority',action.channel_id);
   link(links,'Assignment','production-audit-action-assignment',action.channel_id);
   link(links,'Deadline','production-audit-action-deadline',action.channel_id);
   card.append(links);results.append(card);
  }
  if(!data.actions.length)line(results,'p','No matching actions.');
  message.textContent='Overview loaded. Open the relevant channel editor to make manual changes.';
 }catch(error){if(current===request&&error.name!=='AbortError')message.textContent='Could not load overview: '+error.message;}
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill))el('management-channel').value=prefill;
load();
