/* Phase 81: read-only per-channel scheduling dashboard. */
const queueArea=document.getElementById('channel-queue-data');
const queueStatus=document.getElementById('channel-queue-status');
async function loadChannelQueue(){
 queueArea.replaceChildren();queueStatus.textContent='Loading channel queue snapshot...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/channel_queue_dashboard.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Queue unavailable');
  const header=document.createElement('article');header.className='card';
  const title=document.createElement('h3');title.textContent='Round-robin cursor: '+data.last_channel_id;
  const next=document.createElement('p');next.textContent='Predicted next channel: '+(data.predicted_next_channel?data.predicted_next_channel.channel_name+' (#'+data.predicted_next_channel.channel_id+')':'None currently eligible');
  const note=document.createElement('p');note.className='muted';note.textContent='Snapshot only; worker selection may change before the next task claim.';
  header.append(title,next,note);queueArea.append(header);
  for(const c of data.channels){
   const card=document.createElement('article');card.className='card';
   const h=document.createElement('h3');h.textContent=c.channel_name+' (#'+c.channel_id+')';
   const state=document.createElement('p');state.textContent=c.paused?'Paused':(!c.enabled?'Disabled':'Enabled');
   const counts=document.createElement('p');counts.textContent='Queued '+c.queued_total+' · Eligible '+c.eligible_queued+' · Exhausted '+c.exhausted_queued;
   const oldest=document.createElement('p');oldest.textContent='Oldest eligible task: '+(c.oldest_eligible_task_id??'None')+' · Dispatch eligible: '+(c.dispatch_eligible?'Yes':'No');
   card.append(h,state,counts,oldest);queueArea.append(card);
  }
  if(!data.channels.length)queueArea.textContent='No channels configured.';
  queueStatus.textContent='Read-only snapshot · Cursor updated '+data.cursor_updated_at;
 }catch(e){queueStatus.textContent='Queue dashboard error: '+e.message;}
}
document.getElementById('refresh-channel-queue').addEventListener('click',loadChannelQueue);
loadChannelQueue();
