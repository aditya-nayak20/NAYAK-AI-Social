// Phase 59: Explicit human review of pending scenes for the inspected script.
async function renderSceneReview(scriptTaskId){
 const host=document.getElementById('video-scene-review');
 host.replaceChildren();
 if(!Number.isSafeInteger(scriptTaskId)||scriptTaskId<1)return;
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/scenes.php?task_id='+encodeURIComponent(scriptTaskId),{cache:'no-store'});
  const data=await response.json();
  if(!response.ok)throw Error(data.error||'Scenes unavailable');
  if(!data.scenes.length){host.textContent='No scenes planned for this script.';return;}
  const heading=document.createElement('h3');heading.textContent='Scene Review — Script #'+scriptTaskId;host.append(heading);
  for(const scene of data.scenes){
   const card=document.createElement('article');card.className='card';card.dataset.reviewSceneId=String(scene.id);
   const title=document.createElement('h4');title.textContent='Scene '+scene.scene_number+' · '+scene.status;card.append(title);
   const narration=document.createElement('p');narration.textContent='Narration: '+scene.narration;card.append(narration);
   const promptLabel=document.createElement('label');promptLabel.textContent='Image prompt (10–600 characters)';card.append(promptLabel);
   const input=document.createElement('textarea');input.value=scene.image_prompt||'';input.maxLength=600;input.rows=4;input.disabled=scene.status!=='pending_review';card.append(input);
   const imageStatus=document.createElement('p');imageStatus.textContent='Image: '+(scene.image_status||'not generated');card.append(imageStatus);
   const queueInfo=document.createElement('p');queueInfo.textContent='Image queue: '+(scene.image_queue_status||'not queued');card.append(queueInfo);
   if(scene.status==='approved'&&!scene.image_status&&!scene.image_queue_status){
    const enqueue=document.createElement('button');enqueue.type='button';enqueue.textContent='Queue AI image generation';
    enqueue.addEventListener('click',()=>submitSceneImageAction(scene.id,'queue',scene.scene_number));card.append(enqueue);
   }
   if(scene.status==='approved'&&scene.image_status==='generated'){
    const approve=document.createElement('button');approve.type='button';approve.textContent='Approve generated image';
    approve.addEventListener('click',()=>submitSceneImageAction(scene.id,'approve',scene.scene_number));card.append(approve);
   }
   if(scene.status==='pending_review'){
    for(const decision of ['approved','rejected']){
     const button=document.createElement('button');button.type='button';button.textContent=decision==='approved'?'Approve scene':'Reject scene';
     button.addEventListener('click',async()=>{
      if(videoBusy)return;
      const promptText=input.value.trim();
      if(promptText.length<10||promptText.length>600){videoStatus.textContent='Image prompt must be 10–600 characters.';return;}
      if(!window.confirm((decision==='approved'?'Approve':'Reject')+' scene #'+scene.scene_number+'? This decision cannot be edited from this panel afterward.'))return;
      const token=window.prompt('Enter local APP_WRITE_TOKEN for this scene decision (not saved):');if(!token)return;
      videoBusy=true;button.disabled=true;videoStatus.textContent='Submitting scene decision...';
      try{
       const r=await fetch('../../../backend/php/api/orchestrator/scene_review.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({scene_id:Number(scene.id),decision,image_prompt:promptText,confirmation:'REVIEW_SCENE'}),cache:'no-store'});
       const result=await r.json();if(!r.ok)throw Error(result.error||'Review rejected');
       await inspectVideoPipeline();videoStatus.textContent='Scene #'+scene.scene_number+' '+decision+'.';
      }catch(error){videoStatus.textContent='Review failed: '+error.message;button.disabled=false;}
      finally{videoBusy=false;}
     });card.append(button);
    }
   }
   host.append(card);
  }
 }catch(error){host.textContent='Scene review unavailable: '+error.message;}
}

async function submitSceneImageAction(sceneId,action,number){
 if(videoBusy)return;
 const cfg=action==='queue'
  ?{endpoint:'scene_image_enqueue.php',payload:{scene_id:Number(sceneId),confirmation:'QUEUE_SCENE_IMAGE'},label:'Queue AI image generation'}
  :{endpoint:'scene_image.php',payload:{scene_id:Number(sceneId),action:'approve',confirmation:'APPROVE_SCENE_IMAGE'},label:'Approve generated image'};
 if(!window.confirm(cfg.label+' for scene #'+number+'? This does not render or publish video.'))return;
 const token=window.prompt('Enter local APP_WRITE_TOKEN for this action (not saved):');if(!token)return;
 videoBusy=true;videoStatus.textContent='Submitting image action...';
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/'+cfg.endpoint,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(cfg.payload),cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Image action rejected');
  await inspectVideoPipeline();videoStatus.textContent=cfg.label+' completed for scene #'+number+'.';
 }catch(error){videoStatus.textContent='Image action failed: '+error.message;}
 finally{videoBusy=false;}
}
