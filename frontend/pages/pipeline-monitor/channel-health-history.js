/* Phase 97: explicit manual history snapshot, never on page load. */
const healthHistoryStatus=document.getElementById('channel-health-history-status');
const healthHistoryList=document.getElementById('channel-health-history-list');
const healthHistoryDays=document.getElementById('channel-health-history-days');
async function refreshChannelHealthHistory(){
 healthHistoryStatus.textContent='Loading saved snapshots...';healthHistoryList.replaceChildren();
 try{
  const res=await fetch('../../../backend/php/api/orchestrator/channel_health_history.php?days='+encodeURIComponent(healthHistoryDays.value),{cache:'no-store'});
  const data=await res.json();if(!res.ok)throw Error(data.error||'History request failed');
  const last=new Map();
  for(const h of data.history){
   const p=document.createElement('p');
   const previous=last.get(h.channel_id);
   const delta=h.score===null||previous===undefined||previous===null?'N/A':(Number(h.score)-Number(previous));
   p.textContent=h.snapshot_at+' · '+h.channel_name+' · '+(h.score===null?'No data':h.score+'/100')+' · '+h.grade+' · Failed '+h.failed_tasks+' · Running '+h.running_tasks;
   healthHistoryList.append(p);
   if(!last.has(h.channel_id))last.set(h.channel_id,h.score);
  }
  healthHistoryStatus.textContent=data.history.length+' saved records (latest first, max 200). Snapshots are manual; no auto recovery.';
 }catch(e){healthHistoryStatus.textContent='Error: '+e.message;}
}
async function recordChannelHealthSnapshot(){
 if(!confirm('Save a health snapshot for all channels? This writes history only.'))return;
 const token=prompt('APP_WRITE_TOKEN (not saved):');if(!token)return;
 healthHistoryStatus.textContent='Recording snapshot...';
 try{
  const res=await fetch('../../../backend/php/api/orchestrator/channel_health_history.php',{
   method:'POST',headers:{'Content-Type':'application/json','X-APP-WRITE-TOKEN':token},
   body:JSON.stringify({days:Number(healthHistoryDays.value),confirmation:'RECORD_CHANNEL_HEALTH_SNAPSHOT'})
  });
  const data=await res.json();if(!res.ok)throw Error(data.error||'Snapshot failed');
  await refreshChannelHealthHistory();
  healthHistoryStatus.textContent='Recorded '+data.recorded+' channel snapshots. No production tasks changed.';
 }catch(e){healthHistoryStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-channel-health-history').addEventListener('click',refreshChannelHealthHistory);
document.getElementById('record-channel-health-snapshot').addEventListener('click',recordChannelHealthSnapshot);
refreshChannelHealthHistory();
