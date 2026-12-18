const videoStatus=document.getElementById('video-pipeline-status'),videoArea=document.getElementById('video-pipeline-data');
let videoBusy=false;
async function runGuidedAction(action,scriptId,projectId){
 if(videoBusy)return;
 const actions={
  plan_scenes:{endpoint:'scenes.php',confirmation:'PLAN_SCENES',label:'Plan draft scenes',payload:{task_id:scriptId}},
  stage_media:{endpoint:'script_to_media.php',confirmation:'STAGE_APPROVED_SCRIPT',label:'Stage approved images into media review queue',payload:{task_id:scriptId,use_approved_scenes:true}}
 };
 const cfg=actions[action];if(!cfg||!Number.isSafeInteger(scriptId)||scriptId<1)return;
 if(!window.confirm(cfg.label+' for project #'+projectId+'? This writes to the local database. It will NOT publish anything.'))return;
 const token=window.prompt('Enter local APP_WRITE_TOKEN for this one action (not saved):');
 if(!token)return;
 videoBusy=true;videoStatus.textContent='Submitting explicitly approved action...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/'+cfg.endpoint,{
   method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},
   body:JSON.stringify({...cfg.payload,confirmation:cfg.confirmation}),cache:'no-store'
  });
  const data=await response.json();
  if(!response.ok)throw Error(data.error||'Action rejected by server');
  await inspectVideoPipeline();
  videoStatus.textContent=cfg.label+' succeeded. Inspect the updated state and complete further reviews manually.';
 }catch(error){videoStatus.textContent='Action not completed: '+error.message;}
 finally{videoBusy=false;}
}
async function inspectVideoPipeline(){
 videoArea.replaceChildren();document.getElementById('video-scene-review').replaceChildren();videoStatus.textContent='Inspecting project...';
 const raw=document.getElementById('video-project-id').value.trim();
 if(!/^[1-9][0-9]*$/.test(raw)){videoStatus.textContent='Enter a valid project ID.';return;}
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/video_pipeline_readiness.php?project_id='+encodeURIComponent(raw),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Unable to inspect project');
  const title=document.createElement('h3');title.textContent=data.project.title+' · '+(data.project.channel_name||'No channel');videoArea.append(title);
  for(const step of data.steps){const p=document.createElement('p');p.textContent=step.name+': '+step.state;videoArea.append(p);}
  const guidance=document.createElement('article');guidance.className='card';
  const nextTitle=document.createElement('h3');nextTitle.textContent='Recommended next step: '+data.next_action.label;
  const why=document.createElement('p');why.textContent=data.next_action.reason+' · Human approval required.';
  guidance.append(nextTitle,why);
  if(['plan_scenes','stage_media'].includes(data.next_action.code)&&Number.isSafeInteger(Number(data.script_task_id))&&Number(data.script_task_id)>0){
   const button=document.createElement('button');button.type='button';
   button.textContent=data.next_action.code==='plan_scenes'?'Confirm: Plan scenes':'Confirm: Stage media';
   button.addEventListener('click',()=>runGuidedAction(data.next_action.code,Number(data.script_task_id),Number(data.project.id)));
   guidance.append(button);
  }
  const link=document.createElement('a');link.href='../orchestrator/';link.textContent='Open Orchestrator for other manual actions';guidance.append(link);
  videoArea.append(guidance);
  const hint=document.createElement('p');hint.textContent='Only scene planning and media staging can be triggered here. All approvals, image generation, rendering and uploads remain separate.';
  videoArea.append(hint);videoStatus.textContent='Project inspection complete.';
  if(data.script_task_id)await renderSceneReview(Number(data.script_task_id));
 }catch(e){videoStatus.textContent='Inspection error: '+e.message;}
}
document.getElementById('inspect-video-pipeline').addEventListener('click',inspectVideoPipeline);
