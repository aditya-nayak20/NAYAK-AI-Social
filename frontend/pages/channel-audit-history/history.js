/* Phase 112: manual-only snapshots; read-only history display. */
const historyStatus=document.getElementById('history-status');
const historyResults=document.getElementById('history-results');
const saveStatus=document.getElementById('history-save-status');
async function loadAuditHistory(){
 historyResults.replaceChildren();historyStatus.textContent='Loading saved audit snapshots...';
 const raw=document.getElementById('history-channel').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){historyStatus.textContent='Invalid channel ID';return;}
 const params=new URLSearchParams({limit:'100'});if(raw)params.set('channel_id',raw);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/channel_audit_health_history.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'History unavailable');
  for(const item of data.history){
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent=(item.channel_name||'Channel')+' · '+item.snapshot_at;
   const totals=document.createElement('p');
   const reviewed=['scripts','scenes','images','videos'].reduce((n,k)=>n+Number(item['reviewed_'+k]||0),0);
   const issues=['scripts','scenes','images','videos'].reduce((n,k)=>n+Number(item['issue_'+k]||0),0);
   totals.textContent='Sample limit: '+item.sample_limit+' · Reviewed: '+reviewed+' · Potential issues: '+issues;
   const detail=document.createElement('p');detail.textContent=['scripts','scenes','images','videos'].map(k=>k+': '+item['reviewed_'+k]+' sampled / '+item['issue_'+k]+' flagged').join(' · ');
   card.append(heading,totals,detail);historyResults.append(card);
  }
  if(!data.history.length)historyResults.textContent='No manually saved snapshots found.';
  historyStatus.textContent=data.history.length+' saved snapshots loaded. No changes made.';
 }catch(error){historyStatus.textContent='History error: '+error.message;}
}
async function recordAuditSnapshot(){
 saveStatus.textContent='';
 if(!window.confirm('Record a sampled audit health snapshot for all channels? This writes history records but does not approve or publish anything.'))return;
 const token=window.prompt('Enter APP_WRITE_TOKEN to authorize this manual snapshot:');
 if(!token){saveStatus.textContent='Snapshot cancelled.';return;}
 const button=document.getElementById('history-save');button.disabled=true;
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/channel_audit_health_history.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({limit:Number(document.getElementById('history-sample').value),confirmation:'RECORD_AUDIT_HEALTH_SNAPSHOT'})});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Snapshot failed');
  saveStatus.textContent='Recorded '+data.recorded_channels+' channel snapshots. ID: '+data.snapshot_id;
  await loadAuditHistory();
 }catch(error){saveStatus.textContent='Snapshot error: '+error.message;}
 finally{button.disabled=false;}
}
document.getElementById('history-refresh').addEventListener('click',loadAuditHistory);
document.getElementById('history-save').addEventListener('click',recordAuditSnapshot);
loadAuditHistory();
