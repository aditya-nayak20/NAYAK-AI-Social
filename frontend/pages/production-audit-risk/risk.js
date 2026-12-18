/* Phase 114: safe DOM-only sampled audit risk rendering. */
const riskStatus=document.getElementById('risk-status');
const riskSummary=document.getElementById('risk-summary');
const riskChannels=document.getElementById('risk-channels');
async function loadRiskIndicators(){
 riskStatus.textContent='Loading sampled audit indicators...';riskSummary.replaceChildren();riskChannels.replaceChildren();
 try{
  const limit=document.getElementById('risk-limit').value;
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_risk_indicators.php?limit='+encodeURIComponent(limit),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Indicators unavailable');
  const counts={high:0,watch:0,low_in_sample:0,unknown:0};
  for(const channel of data.channels){counts[channel.indicator]=(counts[channel.indicator]||0)+1;
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent=channel.channel_name+' · '+channel.indicator;
   const latest=document.createElement('p');latest.textContent=channel.latest?'Latest sample: '+channel.latest.reviewed+' reviewed, '+channel.latest.issues+' issues, '+(channel.latest.rate===null?'N/A':channel.latest.rate+'%')+' issue rate':'No recorded snapshot';
   const signals=document.createElement('p');signals.textContent='Signals: '+(channel.signals.join(', ')||'none')+(channel.issue_rate_delta_percentage_points===null?'':' · Rate delta: '+channel.issue_rate_delta_percentage_points+' percentage points');
   const link=document.createElement('a');link.href='../production-audit-health-trends/?channel_id='+encodeURIComponent(channel.channel_id);link.textContent='View channel trend';
   const adviceTitle=document.createElement('h4');adviceTitle.textContent='Recommended manual follow-up';
   const advice=document.createElement('ul');
   for(const recommendation of (channel.recommendations||[])){
    const item=document.createElement('li');item.textContent='['+recommendation.priority+'] '+recommendation.message;advice.append(item);
   }
   card.append(heading,latest,signals,adviceTitle,advice,link);riskChannels.append(card);
  }
  const summary=document.createElement('p');summary.textContent='Channels: '+data.returned_count+' · High '+counts.high+' · Watch '+counts.watch+' · Low in sample '+counts.low_in_sample+' · Unknown '+counts.unknown+'. '+data.note;riskSummary.append(summary);
  riskStatus.textContent='Read-only indicators loaded.';
 }catch(error){riskStatus.textContent='Could not load indicators: '+error.message;}
}
document.getElementById('risk-refresh').addEventListener('click',loadRiskIndicators);
loadRiskIndicators();
