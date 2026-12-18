/* Phase 106: read-only DOM-safe audit events. */
const auditStatus=document.getElementById('audit-status');
const auditHost=document.getElementById('audit-events');
async function loadScriptAuditHistory(){
 auditHost.replaceChildren();auditStatus.textContent='Loading script review events...';
 const raw=document.getElementById('audit-project').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){auditStatus.textContent='Enter a valid positive project ID.';return;}
 const params=new URLSearchParams({limit:document.getElementById('audit-limit').value});
 if(raw)params.set('project_id',raw);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/script_review_audit_history.php?'+params.toString(),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'History unavailable');
  for(const event of data.events){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=(event.event_type==='quality_approved'?'Approved':'Rejected')+' · Script #'+event.task_id;
   const meta=document.createElement('p');meta.textContent='Project #'+event.project_id+' · '+(event.project_title||'Untitled')+' · '+(event.channel_name||'No channel')+' · '+event.created_at;
   const notes=document.createElement('p');notes.textContent='Review notes: '+(event.review_notes===null?'Not available (legacy/other event)':event.review_notes||'None provided');
   const current=document.createElement('p');current.textContent='Current quality status: '+(event.current_quality_status||'Unknown')+' · Event source: '+event.record_source;
   const link=document.createElement('a');const url=new URL('../pipeline-monitor/',window.location.href);url.searchParams.set('project_id',String(event.project_id));url.searchParams.set('review_kind','scripts');url.searchParams.set('review_item_id',String(event.task_id));link.href=url.href;link.textContent='Inspect script project';
   card.append(title,meta,notes,current,link);auditHost.append(card);
  }
  auditStatus.textContent=data.returned_count+' events loaded (max '+data.limit+'). Historical event time is from the database; no automatic decisions.';
  if(!data.events.length)auditHost.textContent='No script quality decisions found for this filter.';
 }catch(error){auditStatus.textContent='Audit history error: '+error.message;}
}
document.getElementById('audit-refresh').addEventListener('click',loadScriptAuditHistory);
loadScriptAuditHistory();
