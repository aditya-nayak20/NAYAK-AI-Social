const recovery=document.getElementById('recovery'),recoveryStatus=document.getElementById('recovery-status');
const node=(tag,text)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=String(text);return e;};
async function inspectRecovery(){
 recoveryStatus.textContent='Checking failed and running tasks...';recovery.replaceChildren();
 try{
  const selected=document.getElementById('channel').value;
  const url='../../../backend/php/api/orchestrator/pipeline_recovery.php'+(selected?'?channel_id='+encodeURIComponent(selected):'');
  const response=await fetch(url,{cache:'no-store'});const data=await response.json();
  if(!response.ok)throw Error(data.error||'Recovery status unavailable');
  recoveryStatus.textContent=data.summary.failed+' failed · '+data.summary.running+' running · '+data.summary.possibly_stalled+' possibly stalled (30m threshold)';
  for(const t of data.tasks){
   const card=node('article');card.className='card';
   card.append(node('h3',t.agent.toUpperCase()+' #'+t.task_id+' · '+t.status));
   card.append(node('p',t.channel_name+' · '+t.project_title+' · Attempts '+t.attempts+'/'+t.max_attempts));
   card.append(node('p','Last update: '+t.updated_at));
   if(t.error_message)card.append(node('p','Stored error: '+t.error_message));
   if(t.possibly_stalled)card.append(node('p','Possibly stalled — inspect Windows worker and logs; do not blindly retry.'));
   if(t.channel_paused)card.append(node('p','Channel is paused.'));
   const investigate=node('button','Investigate task');investigate.type='button';
   const investigation=node('div');investigation.className='task-investigation';
   investigate.addEventListener('click',()=>investigateTask(t.task_id,investigation,investigate));
   card.append(investigate,investigation);
   if(t.manual_retry_eligible){
    const button=node('button','Retry failed task');button.type='button';
    button.addEventListener('click',async()=>{
     if(!confirm('Retry failed task #'+t.task_id+'? This queues AI work; it does not upload.'))return;
     const token=prompt('Enter APP_WRITE_TOKEN for manual retry:');
     if(!token||token.length<24)return;
     button.disabled=true;
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/pipeline_manual_retry.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({task_id:t.task_id,confirmation:'RETRY_FAILED_PIPELINE_TASK'})});
      const result=await response.json();if(!response.ok)throw Error(result.error||'Retry failed');
      recoveryStatus.textContent='Task #'+result.task_id+' queued. Worker must process it.';await inspectRecovery();
     }catch(e){recoveryStatus.textContent='Retry error: '+e.message;button.disabled=false;}
    });card.append(button);
   }
   recovery.append(card);
  }
  if(!data.tasks.length)recovery.textContent='No failed or running tasks found.';
 }catch(e){recoveryStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-recovery').addEventListener('click',inspectRecovery);
document.getElementById('channel').addEventListener('change',inspectRecovery);
inspectRecovery();
