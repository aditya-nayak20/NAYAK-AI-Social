/* Phase 88: manual stalled-task triage. Does not reset running tasks. */
const triageList=document.getElementById('stalled-task-triage-list');
const triageStatus=document.getElementById('stalled-task-triage-status');
async function loadStalledTaskTriage(){
 triageList.replaceChildren();triageStatus.textContent='Loading stalled tasks...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/stalled_task_triage.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Request failed');
  if(!data.tasks.length){triageStatus.textContent='No running tasks older than 30 minutes.';return;}
  for(const task of data.tasks){
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent='Task #'+task.task_id+' · '+task.agent+' · '+task.age_minutes+' minutes';
   const info=document.createElement('p');info.textContent='Channel: '+(task.channel_name||'Unassigned')+' · Status: '+task.status+' · Attempts: '+task.attempts+'/'+task.max_attempts;
   const choice=document.createElement('select');choice.setAttribute('aria-label','Triage decision for task '+task.task_id);
   for(const value of ['investigating','external_effects_checked','do_not_retry']){const option=document.createElement('option');option.value=value;option.textContent=value.replaceAll('_',' ');option.selected=value===task.decision;choice.append(option);}
   const notes=document.createElement('textarea');notes.rows=3;notes.maxLength=1000;notes.placeholder='Explain worker/process/provider checks (at least 10 characters)';notes.value=task.notes||'';
   const button=document.createElement('button');button.type='button';button.textContent='Save triage notes';
   button.addEventListener('click',async()=>{
    if(!confirm('Save investigation record for task #'+task.task_id+'? This does NOT reset the task.'))return;
    const token=prompt('Enter APP_WRITE_TOKEN');if(!token)return;
    button.disabled=true;
    try{
     const response=await fetch('../../../backend/php/api/orchestrator/stalled_task_triage.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({task_id:Number(task.task_id),decision:choice.value,notes:notes.value.trim(),confirmation:'RECORD_STALLED_TASK_TRIAGE'})});
     const result=await response.json();if(!response.ok)throw Error(result.error||'Save failed');
     triageStatus.textContent='Saved task #'+task.task_id+'; task remains running.';
     await loadStalledTaskTriage();
    }catch(error){triageStatus.textContent='Error: '+error.message;button.disabled=false;}
   });
   card.append(heading,info,choice,notes,button);triageList.append(card);
  }
  triageStatus.textContent='Stale tasks need human investigation. No automatic reset or retry.';
 }catch(error){triageStatus.textContent='Error: '+error.message;}
}
document.getElementById('refresh-stalled-task-triage').addEventListener('click',loadStalledTaskTriage);
loadStalledTaskTriage();
