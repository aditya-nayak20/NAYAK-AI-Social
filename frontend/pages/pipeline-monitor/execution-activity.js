/* Phase 91: read-only execution activity dashboard. */
const activityStatus=document.getElementById('execution-activity-status');
const activityList=document.getElementById('execution-activity-list');
async function refreshExecutionActivity(){
 activityStatus.textContent='Loading execution activity...';activityList.replaceChildren();
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/execution_activity.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Request failed');
  for(const task of data.tasks){
   const item=document.createElement('p');
   item.textContent='#'+task.task_id+' · '+task.agent+' · '+(task.channel_name||'Unassigned')+' · stage '+(task.execution_stage||'legacy/unknown')+' · '+task.seconds_since_activity+'s since checkpoint'+(task.possibly_stalled?' · POSSIBLY STALLED':'')+(task.has_fencing_token?' · fenced':' · no token')+' · '+task.timeout_monitor.warning_level+' · '+(task.timeout_monitor.warning_codes.join(', ')||'no timeout warnings');
   activityList.append(item);
  }
  activityStatus.textContent=data.tasks.length+' running tasks. Timeouts are diagnostic only. No lease expiry or automatic takeover.';
 }catch(error){activityStatus.textContent='Error: '+error.message;}
}
document.getElementById('refresh-execution-activity').addEventListener('click',refreshExecutionActivity);
refreshExecutionActivity();
