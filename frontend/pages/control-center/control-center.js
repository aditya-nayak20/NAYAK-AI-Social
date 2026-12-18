/* Phase 100: DOM-safe read-only production control center. */
const status=document.getElementById('control-status');
const summary=document.getElementById('control-summary');
const channels=document.getElementById('control-channels');
const workers=document.getElementById('control-workers');
function card(container,title,lines){
 const article=document.createElement('article');article.className='card';
 const heading=document.createElement('h3');heading.textContent=title;article.append(heading);
 for(const line of lines){const p=document.createElement('p');p.textContent=line;article.append(p);}
 container.append(article);
}
async function refreshControlCenter(){
 status.textContent='Loading production overview...';
 summary.replaceChildren();channels.replaceChildren();workers.replaceChildren();
 try{
  const days=document.getElementById('control-days').value;
  const response=await fetch('../../../backend/php/api/orchestrator/production_control_center.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Overview unavailable');
  const s=data.summary;
  card(summary,'All channels',['Channels '+s.channels,'Queued '+s.queued+' · Running '+s.running,'Awaiting human review '+s.awaiting_review+' · Failed '+s.failed,'High risk '+s.risk_high+' · Watch '+s.risk_watch+' · Unknown '+s.risk_unknown]);
  for(const c of data.channels){
   card(channels,c.channel_name+' · '+(c.health.score===null?'No score':c.health.score+'/100')+' · '+c.risk.level.toUpperCase(),[
    'Queued '+c.queued+' · Running '+c.running+' · Awaiting review '+c.awaiting_review+' · Failed '+c.failed,
    'Signals: '+(c.risk.signals.join(', ')||'None observed'),
    'Recommended check: '+c.risk.recommended_action,
    'Last saved risk snapshot: '+(c.latest_snapshot_at||'None')
   ]);
  }
  for(const w of data.workers)card(workers,w.worker_name,['Last status '+(w.last_status||'Unknown'),'Started '+(w.last_started_at||'Never'),'Finished '+(w.last_finished_at||'Never')]);
  if(!data.workers.length)workers.textContent='No worker heartbeat records found.';
  status.textContent='Read-only snapshot. No automatic actions. Health and risk are operational heuristics, not content or YouTube compliance scores.';
 }catch(e){status.textContent='Error: '+e.message;}
}
document.getElementById('control-refresh').addEventListener('click',refreshControlCenter);
refreshControlCenter();
