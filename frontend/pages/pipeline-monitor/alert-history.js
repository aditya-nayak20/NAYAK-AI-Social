const historyArea=document.getElementById('alert-history'),historyStatus=document.getElementById('alert-history-status');
async function loadAlertHistory(){
 historyArea.replaceChildren();historyStatus.textContent='Loading saved alert history...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/alert_history.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'History unavailable');
  for(const a of data.history){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=a.severity.toUpperCase()+' · '+a.source_name+' · '+a.status;
   const msg=document.createElement('p');msg.textContent=a.message;
   const dates=document.createElement('p');dates.textContent='First: '+a.first_seen_at+' · Last: '+a.last_seen_at+(a.resolved_at?' · Resolved: '+a.resolved_at:'');
   card.append(title,msg,dates);historyArea.append(card);
  }
  historyStatus.textContent=data.history.length+' saved alert records. Snapshot updates require authenticated API action.';
  if(!data.history.length)historyArea.textContent='No snapshots recorded yet.';
 }catch(e){historyStatus.textContent='Alert history error: '+e.message;}
}
document.getElementById('refresh-alert-history').addEventListener('click',loadAlertHistory);
loadAlertHistory();
