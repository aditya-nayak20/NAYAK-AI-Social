// Phase 64 — read-only, project-scoped publishing readiness checks.
async function renderProjectPublishingReadiness(projectId){
 const host=document.getElementById('video-publishing-readiness');host.replaceChildren();
 const heading=document.createElement('h3');heading.textContent='YouTube private publishing readiness';host.append(heading);
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/project_publishing_readiness.php?project_id='+encodeURIComponent(projectId),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Readiness unavailable');
  if(!data.videos.length){const p=document.createElement('p');p.textContent='No rendered videos in this project.';host.append(p);return;}
  for(const item of data.videos){
   const panel=document.createElement('article');panel.className='card';
   const title=document.createElement('h4');title.textContent='Job #'+item.media_job_id+' · '+(item.channel_name||'No channel');panel.append(title);
   for(const check of item.checks){const p=document.createElement('p');p.textContent=(check.passed?'✓ ':'✗ ')+check.name;panel.append(p);}
   const summary=document.createElement('p');summary.textContent=item.ready_for_manual_private_upload_review?'Metadata checks passed — manual private upload review only':'Not ready for manual private upload';panel.append(summary);
   host.append(panel);
  }
  const note=document.createElement('p');note.textContent='No uploads performed. OAuth freshness, file playback and platform policies need separate checks.';host.append(note);
 }catch(error){host.textContent='Readiness check failed: '+error.message;}
}
