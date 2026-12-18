const videoStatus=document.getElementById('video-pipeline-status'),videoArea=document.getElementById('video-pipeline-data');
async function inspectVideoPipeline(){
 videoArea.replaceChildren();videoStatus.textContent='Inspecting project...';
 const raw=document.getElementById('video-project-id').value.trim();
 if(!/^[1-9][0-9]*$/.test(raw)){videoStatus.textContent='Enter a valid project ID.';return;}
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/video_pipeline_readiness.php?project_id='+encodeURIComponent(raw),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Unable to inspect project');
  const title=document.createElement('h3');title.textContent=data.project.title+' · '+(data.project.channel_name||'No channel');videoArea.append(title);
  for(const step of data.steps){const p=document.createElement('p');p.textContent=step.name+': '+step.state;videoArea.append(p);}
  const guidance=document.createElement('article');guidance.className='card';const nextTitle=document.createElement('h3');nextTitle.textContent='Recommended next step: '+data.next_action.label;const why=document.createElement('p');why.textContent=data.next_action.reason+' · Human approval required.';guidance.append(nextTitle,why);const link=document.createElement('a');link.href='../orchestrator/';link.textContent='Open Orchestrator for manual actions';guidance.append(link);videoArea.append(guidance);
  const hint=document.createElement('p');hint.textContent='Use the Orchestrator and Production Manager for separate human-approved actions. This panel does not execute them.';videoArea.append(hint);
  videoStatus.textContent='Read-only project inspection complete.';
 }catch(e){videoStatus.textContent='Inspection error: '+e.message;}
}
document.getElementById('inspect-video-pipeline').addEventListener('click',inspectVideoPipeline);
