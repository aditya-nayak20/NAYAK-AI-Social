/* Phase 112: explicit manual snapshots and read-only history. */
const statusNode=document.getElementById('history-status');
const rowsNode=document.getElementById('history-rows');
async function loadAuditHistory(){
 statusNode.textContent='Loading snapshots...';rowsNode.replaceChildren();
 const raw=document.getElementById('history-channel').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){statusNode.textContent='Invalid channel ID.';return;}
 const params=new URLSearchParams({limit:'100'});if(raw)params.set('channel_id',raw);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_health_history.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'History unavailable');
  for(const entry of data.history){
   const box=document.createElement('article');box.className='card';
   const title=document.createElement('h3');title.textContent=entry.channel_name+' · '+entry.sampled_at+' UTC';
   const reviewed=['scripts','scenes','images','videos'].reduce((n,k)=>n+Number(entry['reviewed_'+k]||0),0);
   const issues=['scripts','scenes','images','videos'].reduce((n,k)=>n+Number(entry['issues_'+k]||0),0);
   const detail=document.createElement('p');detail.textContent='Sampled '+reviewed+' · Issues '+issues+' · Per-stage limit '+entry.sample_limit+' · Snapshot '+entry.snapshot_id;
   box.append(title,detail);rowsNode.append(box);
  }
  if(!data.history.length)rowsNode.textContent='No manual snapshots recorded yet.';
  statusNode.textContent='Read-only snapshot history loaded. Samples are not complete audits.';
 }catch(e){statusNode.textContent='Could not load history: '+e.message;}
}
async function recordAuditSnapshot(){
 if(!confirm('Record a sampled audit health snapshot for all listed channels? This writes history only.'))return;
 const token=prompt('Enter local API write token:');if(!token)return;
 statusNode.textContent='Recording manual snapshot...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_health_history.php',{method:'POST',headers:{'Content-Type':'application/json','X-Write-Token':token},body:JSON.stringify({limit:Number(document.getElementById('history-sample').value),confirmation:'RECORD_AUDIT_HEALTH_SNAPSHOT'})});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Snapshot failed');
  statusNode.textContent='Snapshot recorded for '+data.recorded+' channels.';await loadAuditHistory();
 }catch(e){statusNode.textContent='Snapshot not confirmed: '+e.message;}
}
document.getElementById('history-load').addEventListener('click',loadAuditHistory);
document.getElementById('history-record').addEventListener('click',recordAuditSnapshot);
loadAuditHistory();
