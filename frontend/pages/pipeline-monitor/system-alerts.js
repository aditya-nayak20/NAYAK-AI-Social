const alertsArea=document.getElementById('system-alerts'),alertsStatus=document.getElementById('system-alerts-status');
async function loadSystemAlerts(){
 alertsArea.replaceChildren();alertsStatus.textContent='Checking recorded system signals...';
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/system_alerts.php',{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Alerts unavailable');
  for(const a of data.alerts){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=a.level.toUpperCase()+' · '+a.source;
   const msg=document.createElement('p');msg.textContent=a.message;
   const action=document.createElement('p');action.textContent='Check: '+a.action;
   card.append(title,msg,action);alertsArea.append(card);
  }
  alertsStatus.textContent=data.total+' current alerts from recorded data; no automated recovery.';
  if(!data.total)alertsArea.textContent='No alert thresholds currently met.';
 }catch(e){alertsStatus.textContent='System alert check failed: '+e.message;}
}
document.getElementById('refresh-system-alerts').addEventListener('click',loadSystemAlerts);
loadSystemAlerts();
