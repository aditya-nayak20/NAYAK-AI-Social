/* Phase 95: read-only operational health scoring. */
const channelHealthStatus=document.getElementById('channel-health-status');
const channelHealthList=document.getElementById('channel-health-list');
async function refreshChannelHealth(){
 channelHealthStatus.textContent='Loading channel health...';channelHealthList.replaceChildren();
 try{
  const days=document.getElementById('channel-health-days').value;
  const res=await fetch('../../../backend/php/api/orchestrator/channel_production_health.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await res.json();if(!res.ok)throw Error(data.error||'Request failed');
  for(const c of data.channels){
   const card=document.createElement('article');card.className='card';
   const h=document.createElement('h3');h.textContent=c.channel_name+' · '+(c.health.score===null?'No data':c.health.score+'/100 · '+c.health.grade);
   const p=document.createElement('p');p.textContent='Tasks '+c.total+' · Failed '+c.failed+' · Review drafts '+c.awaiting_review+' · Running '+c.running+' · Queued '+c.queued+' · Channel '+(c.enabled?'enabled':'disabled');
   const details=document.createElement('p');details.textContent='Factors: '+c.health.reasons.join('; ');
   const recTitle=document.createElement('h4');recTitle.textContent='Recommended operator checks';
   const recList=document.createElement('ul');
   for(const rec of c.recommendations||[]){
    const item=document.createElement('li');
    item.textContent=rec.priority.toUpperCase()+' · '+rec.title+' — '+rec.recommended_action;
    recList.append(item);
   }
   card.append(h,p,details,recTitle,recList);channelHealthList.append(card);
  }
  channelHealthStatus.textContent='Operational heuristic only. Not a YouTube policy or content-quality score. No automatic actions.';
 }catch(e){channelHealthStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-channel-health').addEventListener('click',refreshChannelHealth);
refreshChannelHealth();
