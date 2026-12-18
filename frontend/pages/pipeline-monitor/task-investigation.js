/* Phase 78: on-demand read-only investigation for individual failed/stalled tasks. */
async function investigateTask(taskId, target, trigger){
 target.replaceChildren();
 trigger.disabled=true;
 const status=document.createElement('p');status.textContent='Loading task history...';target.append(status);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/task_investigation.php?task_id='+encodeURIComponent(taskId),{cache:'no-store'});
  const data=await response.json();
  if(!response.ok)throw Error(data.error||'Investigation unavailable');
  const t=data.task;
  status.textContent='Task #'+t.id+' · '+t.agent+' · '+t.status+(t.possibly_stalled?' · possibly stalled':'');
  const detail=document.createElement('p');
  detail.textContent='Channel: '+(t.channel_name||'Unassigned')+' · Enabled: '+String(t.channel_enabled)+' · Paused: '+String(t.channel_paused)+' · Attempts: '+t.attempts+'/'+t.max_attempts;
  target.append(detail);
  const label=document.createElement('h4');label.textContent='Recent task events';target.append(label);
  if(!data.events.length){const empty=document.createElement('p');empty.textContent='No recorded events.';target.append(empty);}
  for(const event of data.events){
   const line=document.createElement('p');line.className='task';
   line.textContent=event.created_at+' · '+event.event_type+' · '+event.detail;
   target.append(line);
  }
  const related=document.createElement('p');
  related.textContent='Other tasks in this project: '+data.other_project_tasks.length+'. Review these before retrying.';
  target.append(related);
  if(t.status==='running'){
   const warn=document.createElement('p');warn.className='warning';
   warn.textContent='Running tasks cannot be reset here. Check Windows process, logs and provider outcomes first.';
   target.append(warn);
  }
 }catch(error){status.textContent='Investigation error: '+error.message;}
 finally{trigger.disabled=false;}
}
