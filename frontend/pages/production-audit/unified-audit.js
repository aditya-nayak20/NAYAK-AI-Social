/* Phase 107: read-only, DOM-safe production review records. */
const auditStatus=document.getElementById('audit-status');
const auditRecords=document.getElementById('audit-records');
async function refreshUnifiedAudit(){
 auditRecords.replaceChildren();auditStatus.textContent='Loading review records...';
 const project=document.getElementById('audit-project').value.trim();
 if(project&&!/^[1-9][0-9]{0,14}$/.test(project)){auditStatus.textContent='Invalid project ID';return;}
 const params=new URLSearchParams({limit:'50',kind:document.getElementById('audit-kind').value});
 if(project)params.set('project_id',project);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/unified_production_audit.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Audit unavailable');
  for(const item of data.events){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=item.stage+' · '+item.decision+' · Item #'+item.item_id;
   const meta=document.createElement('p');meta.textContent='Project #'+item.project_id+' · '+(item.project_title||'Untitled')+' · '+(item.channel_name||'No channel');
   const when=document.createElement('p');when.textContent=(item.time_is_decision_time?'Decision time: ':'Reference time (not review time): ')+(item.event_time||'Unavailable');
   const note=document.createElement('p');note.textContent='Notes: '+(item.notes===null?'Not recorded':item.notes||'None');
   const link=document.createElement('a');const url=new URL('../pipeline-monitor/',window.location.href);url.searchParams.set('project_id',String(item.project_id));url.searchParams.set('review_kind',item.stage);url.searchParams.set('review_item_id',String(item.item_id));link.href=url.href;link.textContent='Inspect project review';
   card.append(title,meta,when,note,link);auditRecords.append(card);
  }
  auditStatus.textContent=data.returned_count+' records shown. No approval or publishing actions performed.';
  if(!data.events.length)auditRecords.textContent='No matching review records.';
 }catch(error){auditStatus.textContent='Error: '+error.message;}
}
document.getElementById('audit-refresh').addEventListener('click',refreshUnifiedAudit);
refreshUnifiedAudit();
