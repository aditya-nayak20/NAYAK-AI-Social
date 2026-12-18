/* Phase 82 channel agent priority and capacity settings. */
const policyArea=document.getElementById('channel-agent-policies');
const policyStatus=document.getElementById('channel-agent-policy-status');
async function loadAgentPolicies(){
 policyArea.replaceChildren();policyStatus.textContent='Loading channel policies...';
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/channel_agent_policy.php',{cache:'no-store'});
  const d=await r.json();if(!r.ok)throw Error(d.error||'Unavailable');
  for(const p of d.policies){
   const card=document.createElement('article');card.className='card';
   const h=document.createElement('h3');h.textContent=p.name+' (#'+p.channel_id+')';
   const stats=document.createElement('p');stats.textContent='Queued '+p.queued+'/'+p.max_queued+' (enforced for app queue writers) · Running '+p.running+'/'+p.max_running+(p.queue_over_limit?' · Capacity warning':'');
   const label=document.createElement('label');label.textContent='Priority ';
   const priority=document.createElement('select');
   for(const name of ['high','normal','low']){const o=document.createElement('option');o.value=name;o.textContent=name;if(name===p.priority)o.selected=true;priority.append(o);}
   label.append(priority);
   const running=document.createElement('input');running.type='number';running.min='1';running.max='5';running.value=p.max_running;running.setAttribute('aria-label','Maximum running tasks');
   const queued=document.createElement('input');queued.type='number';queued.min='1';queued.max='1000';queued.value=p.max_queued;queued.setAttribute('aria-label','Advisory queued capacity');
   const save=document.createElement('button');save.type='button';save.textContent='Save policy';
   save.addEventListener('click',async()=>{
    if(!confirm('Save dispatch policy for '+p.name+'? This changes worker scheduling, not publishing.'))return;
    const token=prompt('Enter APP_WRITE_TOKEN:');if(!token||token.length<24)return;
    save.disabled=true;
    try{
     const response=await fetch('../../../backend/php/api/orchestrator/channel_agent_policy.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({channel_id:p.channel_id,priority:priority.value,max_running:Number(running.value),max_queued:Number(queued.value),confirmation:'SAVE_CHANNEL_AGENT_POLICY'})});
     const result=await response.json();if(!response.ok)throw Error(result.error||'Save failed');
     await loadAgentPolicies();
    }catch(e){policyStatus.textContent='Save error: '+e.message;save.disabled=false;}
   });
   card.append(h,stats,label,running,queued,save);policyArea.append(card);
  }
  policyStatus.textContent='Priority affects task selection. Queue capacity blocks supported application queue writers once full.';
 }catch(e){policyStatus.textContent='Policy error: '+e.message;}
}
document.getElementById('refresh-channel-agent-policies').addEventListener('click',loadAgentPolicies);
loadAgentPolicies();
