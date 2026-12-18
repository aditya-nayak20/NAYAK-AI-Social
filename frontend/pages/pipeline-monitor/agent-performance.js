/* Phase 79: read-only per-channel Planner/Script/SEO metrics. */
const perfArea=document.getElementById('agent-performance'),perfStatus=document.getElementById('agent-performance-status');
async function loadAgentPerformance(){
 perfArea.replaceChildren();perfStatus.textContent='Loading agent performance...';
 const days=document.getElementById('agent-performance-days').value;
 const channel=document.getElementById('channel').value;
 const params=new URLSearchParams({days});
 if(channel)params.set('channel_id',channel);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/agent_performance.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Metrics unavailable');
  if(!data.agents.length){perfArea.textContent='No matching tasks in this period.';perfStatus.textContent='No data';return;}
  for(const item of data.agents){
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent=item.channel_name+' · '+item.agent.toUpperCase();
   const counts=document.createElement('p');counts.textContent='Total '+item.total+' · Awaiting review '+item.awaiting_review+' · Failed '+item.failed+' · Queued '+item.queued+' · Running '+item.running+' · Other '+item.other;
   const rate=document.createElement('p');rate.textContent='Terminal draft success: '+(item.observed_terminal_success_percent===null?'N/A':item.observed_terminal_success_percent+'%');
   const elapsed=document.createElement('p');elapsed.textContent='Average creation → review: '+(item.avg_creation_to_review_seconds===null?'N/A':item.avg_creation_to_review_seconds+' sec (includes queue wait)');
   card.append(heading,counts,rate,elapsed);perfArea.append(card);
  }
  perfStatus.textContent='Last '+data.days+' days · Draft success is not human approval or publishing.';
 }catch(e){perfStatus.textContent='Performance error: '+e.message;}
}
document.getElementById('refresh-agent-performance').addEventListener('click',loadAgentPerformance);
document.getElementById('channel').addEventListener('change',loadAgentPerformance);
loadAgentPerformance();
