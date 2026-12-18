/* Phase 99: operator-only risk signals, no automated recovery or publishing. */
const riskStatus=document.getElementById('channel-risk-status');
const riskList=document.getElementById('channel-risk-list');
async function refreshChannelRisk(){
 riskStatus.textContent='Loading operational risk indicators...';riskList.replaceChildren();
 try{
  const days=document.getElementById('channel-risk-days').value;
  const response=await fetch('../../../backend/php/api/orchestrator/channel_production_risk.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Request failed');
  for(const c of data.channels){
   const article=document.createElement('article');article.className='card';
   const heading=document.createElement('h3');heading.textContent=c.channel_name+' · '+c.risk.level.toUpperCase()+' operational risk';
   const signals=document.createElement('p');signals.textContent='Signals: '+(c.risk.signals.length?c.risk.signals.join(', '):'None observed')+' · Snapshots inspected: '+c.observed_snapshots;
   const action=document.createElement('p');action.textContent='Operator check: '+c.risk.recommended_action;
   article.append(heading,signals,action);riskList.append(article);
  }
  riskStatus.textContent='Rule-based warning only, not a prediction. No automatic task or upload actions.';
 }catch(e){riskStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-channel-risk').addEventListener('click',refreshChannelRisk);
refreshChannelRisk();
