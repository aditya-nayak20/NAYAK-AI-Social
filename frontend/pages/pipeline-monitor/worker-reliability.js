/* Phase 94: read-only consolidated worker reliability report. */
const reportStatus=document.getElementById('worker-reliability-status');
const reportList=document.getElementById('worker-reliability-list');
async function refreshWorkerReliability(){
 reportStatus.textContent='Loading worker reliability...';reportList.replaceChildren();
 try{
  const days=document.getElementById('worker-reliability-days').value;
  const response=await fetch('../../../backend/php/api/orchestrator/worker_reliability_report.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Request failed');
  const summary=document.createElement('p');
  summary.textContent='Total '+data.summary.total+' · Review drafts '+data.summary.awaiting_review+' · Failed '+data.summary.failed+' · Running '+data.summary.running+' · Activity warnings '+data.summary.activity_overdue+' · Runtime warnings '+data.summary.runtime_overdue;
  reportList.append(summary);
  for(const a of data.agents){
   const card=document.createElement('article');card.className='card';
   const h=document.createElement('h3');h.textContent=(a.channel_name||'Unassigned')+' · '+a.agent;
   const p=document.createElement('p');
   p.textContent='Tasks '+a.total+' · Drafts '+a.awaiting_review+' · Failed '+a.failed+' · Queued '+a.queued+' · Running '+a.running+' · Draft completion '+(a.draft_completion_percent===null?'N/A':a.draft_completion_percent+'%')+' · Avg execution '+(a.avg_observed_execution_seconds===null?'N/A':a.avg_observed_execution_seconds+'s')+' · Activity overdue '+a.activity_overdue+' · Runtime overdue '+a.runtime_overdue+' · Provider call warning '+a.provider_call_overdue+' · Missing token '+a.missing_fencing_token;
   card.append(h,p);reportList.append(card);
  }
  reportStatus.textContent='Read-only report. Draft completion is not publication. Timeout flags do not authorize automatic recovery.';
 }catch(e){reportStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-worker-reliability').addEventListener('click',refreshWorkerReliability);
refreshWorkerReliability();
