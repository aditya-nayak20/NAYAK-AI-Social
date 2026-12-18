const healthArea=document.getElementById('worker-health'),healthStatus=document.getElementById('worker-health-status');
const healthNode=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=String(text);return n;};
async function loadWorkerHealth(){
 healthStatus.textContent='Loading recorded worker health...';healthArea.replaceChildren();
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/worker_health.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Health unavailable');
  for(const w of data.workers){
   const card=healthNode('article');card.className='card';
   card.append(healthNode('h3',w.label));
   const state=healthNode('p','Health: '+w.health.replaceAll('_',' '));state.className=w.health==='failed'?'error':w.health==='heartbeat_old'?'warning':'muted';card.append(state);
   card.append(healthNode('p','Last started: '+(w.last_started_at||'Not recorded')));
   card.append(healthNode('p','Last finished: '+(w.last_finished_at||'Not recorded')));
   card.append(healthNode('p','Last status: '+(w.last_status||'Unavailable')));
   if(w.detail)card.append(healthNode('p',w.detail));
   healthArea.append(card);
  }
  healthStatus.textContent='Read-only heartbeat snapshot. Check Windows Task Scheduler for actual worker status.';
 }catch(e){healthStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-health').addEventListener('click',loadWorkerHealth);
loadWorkerHealth();
