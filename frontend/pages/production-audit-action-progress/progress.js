/* Phase 117: read-only action progress; safe DOM rendering. */
const progressStatus=document.getElementById('progress-status');
const summary=document.getElementById('progress-summary');
const channelBox=document.getElementById('progress-channels');
const recentBox=document.getElementById('progress-recent');
function makeParagraph(value){const p=document.createElement('p');p.textContent=value;return p;}
function countsLabel(c){return 'Open '+c.open+' · In progress '+c.in_progress+' · Completed '+c.completed+' · Dismissed '+c.dismissed;}
async function loadProgress(){
 summary.replaceChildren();channelBox.replaceChildren();recentBox.replaceChildren();
 const raw=document.getElementById('progress-channel').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){progressStatus.textContent='Invalid channel ID.';return;}
 const params=new URLSearchParams({status:document.getElementById('progress-status-filter').value,limit:document.getElementById('progress-limit').value});
 if(raw)params.set('channel_id',raw);
 progressStatus.textContent='Loading action progress...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_action_progress.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Progress unavailable');
  summary.append(makeParagraph('Matching actions: '+data.total+' · '+countsLabel(data.counts)));
  summary.append(makeParagraph(data.note));
  if(data.channel_breakdown_truncated)summary.append(makeParagraph('Channel breakdown truncated. Filter by channel for a narrower result.'));
  for(const channel of data.channels){
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent=channel.channel_name+' (#'+channel.channel_id+')';
   const link=document.createElement('a');link.href='../production-audit-risk-actions/?channel_id='+encodeURIComponent(channel.channel_id);link.textContent='Open manual tracker';
   card.append(heading,makeParagraph(countsLabel(channel.counts)),link);channelBox.append(card);
  }
  for(const action of data.recent){
   const card=document.createElement('article');card.className='card';
   const heading=document.createElement('h3');heading.textContent='#'+action.id+' · '+action.channel_name+' · '+action.status;
   card.append(heading,makeParagraph(action.recommendation_code+' · '+action.notes),makeParagraph('Last updated '+action.updated_at+' UTC'));recentBox.append(card);
  }
  if(!data.recent.length)recentBox.textContent='No matching manual actions.';
  progressStatus.textContent='Read-only progress loaded.';
 }catch(error){progressStatus.textContent='Could not load progress: '+error.message;}
}
document.getElementById('progress-refresh').addEventListener('click',loadProgress);
loadProgress();
