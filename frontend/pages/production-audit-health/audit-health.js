/* Phase 111: read-only channel review consistency summary. */
const healthStatus=document.getElementById('health-status');
const healthSummary=document.getElementById('health-summary');
const healthChannels=document.getElementById('health-channels');
async function loadAuditHealth(){
 healthSummary.replaceChildren();healthChannels.replaceChildren();healthStatus.textContent='Loading sampled review health...';
 try{
  const limit=document.getElementById('health-limit').value;
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_health.php?limit='+encodeURIComponent(limit),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Audit health unavailable');
  const summary=document.createElement('p');summary.textContent='Sampled review records: '+data.summary.reviewed+' · Potential inconsistencies: '+data.summary.issues+' · Latest '+data.per_stage_limit+' per stage across all channels.';healthSummary.append(summary);
  for(const channel of data.channels){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=channel.channel_name+' · '+channel.status;
   const counts=document.createElement('p');counts.textContent='Reviewed: '+channel.total_reviewed+' · Issues: '+channel.total_issues;
   const breakdown=document.createElement('p');breakdown.textContent=['scripts','scenes','images','videos'].map(stage=>stage+': '+channel.reviewed[stage]+' sampled / '+channel.issues[stage]+' flagged').join(' · ');
   card.append(title,counts,breakdown);healthChannels.append(card);
  }
  const note=document.createElement('p');note.textContent='Unassigned sampled records: '+Object.values(data.unassigned.reviewed).reduce((a,b)=>a+b,0)+'. '+data.note;healthSummary.append(note);
  healthStatus.textContent='Read-only sampled audit summary loaded. No repairs or approvals performed.';
 }catch(error){healthStatus.textContent='Unable to load audit health: '+error.message;}
}
document.getElementById('health-refresh').addEventListener('click',loadAuditHealth);
loadAuditHealth();
