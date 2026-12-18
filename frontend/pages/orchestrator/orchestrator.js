const root='../../../backend/php/api/',form=document.getElementById('task-form'),message=document.getElementById('message'),tasks=document.getElementById('tasks');
async function request(path,body){
 const options=body?{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':document.getElementById('token').value},body:JSON.stringify(body)}:{cache:'no-store'};
 const response=await fetch(root+path,options),data=await response.json();
 if(!response.ok)throw Error(data.error||'Request failed');return data;
}
async function refresh(){
 try{
  const [projects,result]=await Promise.all([request('projects/index.php'),request('orchestrator/index.php')]);
  const picker=document.getElementById('project'),selected=picker.value;picker.replaceChildren(new Option('Choose project',''));
  for(const p of projects.projects)picker.add(new Option('#'+p.id+' '+p.title,String(p.id)));picker.value=selected;
  tasks.replaceChildren();
  if(!result.tasks.length){tasks.textContent='No tasks queued.';return;}
  for(const task of result.tasks){const line=document.createElement('p');line.textContent='#'+task.id+' · '+task.project_title+' · '+task.agent+' · '+task.status+' · attempts '+task.attempts;tasks.append(line);const button=document.createElement('button');button.type='button';button.textContent='View Result & Events';button.addEventListener('click',async()=>{try{const data=await request('orchestrator/details.php?id='+encodeURIComponent(task.id));const pre=document.createElement('pre');pre.textContent=JSON.stringify(data,null,2);const old=line.querySelector('pre');if(old)old.remove();line.append(pre);}catch(error){message.textContent='Error: '+error.message;}});line.append(button);
   if(task.status==='awaiting_review'&&['script','seo'].includes(task.agent)){
    if(task.agent==='script'){
     const plan=document.createElement('button');plan.type='button';plan.textContent='Plan Scenes';
     plan.addEventListener('click',async()=>{
      if(!confirm('Plan up to 8 draft scenes from the human-approved script?'))return;
      try{
       await request('orchestrator/scenes.php',{task_id:Number(task.id),confirmation:'PLAN_SCENES'});
       message.textContent='Scene plan created; review scenes before image generation.';
       showScenes();
      }catch(e){message.textContent=e.message;}
     });line.append(plan);
     const show=document.createElement('button');show.textContent='View Scenes';
     async function showScenes(){
      try{
       const data=await request('orchestrator/scenes.php?task_id='+encodeURIComponent(task.id));
       const old=line.querySelector('.scene-results');if(old)old.remove();
       const panel=document.createElement('div');panel.className='scene-results';
       for(const scene of data.scenes){
        const item=document.createElement('div');const heading=document.createElement('p');
        heading.textContent='Scene '+scene.scene_number+' · '+scene.status+' · Narration: '+scene.narration;
        const field=document.createElement('textarea');field.value=scene.image_prompt;field.maxLength=600;field.rows=3;field.disabled=scene.status!=='pending_review';
        item.append(heading,field);
        if(scene.status==='pending_review'){
         for(const decision of ['approved','rejected']){
          const btn=document.createElement('button');btn.textContent=decision==='approved'?'Approve Scene':'Reject Scene';
          btn.addEventListener('click',async()=>{if(!confirm('Record '+decision+' for scene '+scene.scene_number+'?'))return;
           try{await request('orchestrator/scene_review.php',{scene_id:Number(scene.id),decision,image_prompt:field.value.trim(),confirmation:'REVIEW_SCENE'});await showScenes();}
           catch(e){message.textContent=e.message;}
          });item.append(btn);
         }
        }
        if(scene.status==='approved'){
         const use=document.createElement('button');use.textContent='Use Prompt in Image Studio';
         use.addEventListener('click',()=>{document.getElementById('image-prompt').value=scene.image_prompt;document.getElementById('image-prompt').focus();});
         item.append(use);
        }
        panel.append(item);
       }if(!data.scenes.length)panel.textContent='No scenes yet; use Plan Scenes after quality approval.';
       line.append(panel);
      }catch(e){message.textContent=e.message;}
     }
     show.addEventListener('click',showScenes);line.append(show);
     const plan=document.createElement('button');plan.type='button';plan.textContent='Plan Script Scenes';
     plan.addEventListener('click',async()=>{
      if(!confirm('Create draft scenes from human-approved script #'+task.id+'?'))return;
      try{const result=await request('orchestrator/scenes.php',{task_id:Number(task.id),confirmation:'PLAN_SCENES'});message.textContent=result.scene_count+' scenes created; review required.';}
      catch(e){message.textContent='Scene planning: '+e.message;}
     });line.append(plan);
     const viewScenes=document.createElement('button');viewScenes.type='button';viewScenes.textContent='Review Scenes';
     viewScenes.addEventListener('click',async()=>{
      try{const response=await request('orchestrator/scenes.php?task_id='+task.id);
       const old=line.querySelector('.scene-list');if(old)old.remove();
       const wrap=document.createElement('div');wrap.className='scene-list';
       for(const scene of response.scenes){
        const section=document.createElement('div');const heading=document.createElement('p');
        heading.textContent='Scene '+scene.scene_number+' · '+scene.status+' · '+scene.narration;section.append(heading);
        const promptBox=document.createElement('textarea');promptBox.maxLength=600;promptBox.rows=3;promptBox.value=scene.image_prompt;section.append(promptBox);
        if(scene.status==='pending_review')for(const decision of ['approved','rejected']){
         const b=document.createElement('button');b.type='button';b.textContent=decision==='approved'?'Approve Scene':'Reject Scene';
         b.addEventListener('click',async()=>{if(!confirm('Mark scene '+scene.scene_number+' '+decision+'?'))return;
          try{await request('orchestrator/scene_review.php',{scene_id:Number(scene.id),decision,image_prompt:promptBox.value,confirmation:'REVIEW_SCENE'});message.textContent='Scene '+scene.scene_number+' '+decision;viewScenes.click();}
          catch(e){message.textContent=e.message;}
         });section.append(b);
        }
        if(scene.status==='approved'){
         const info=document.createElement('p');info.textContent='Image: '+(scene.image_filename||'not generated')+' · '+(scene.image_status||'pending');section.append(info);
         if(!scene.image_status){
          const queue=document.createElement('button');queue.type='button';queue.textContent='Queue Image for Background Worker';
          queue.addEventListener('click',async()=>{if(!confirm('Queue scene '+scene.scene_number+' for background image generation?'))return;
           try{await request('orchestrator/scene_image_enqueue.php',{scene_id:Number(scene.id),confirmation:'QUEUE_SCENE_IMAGE'});message.textContent='Scene image queued; Windows worker will generate when running.';}
           catch(e){message.textContent=e.message;}
          });section.append(queue);
         }
         if(!scene.image_status){
          const generate=document.createElement('button');generate.type='button';generate.textContent='Generate Scene Image';
          generate.addEventListener('click',async()=>{if(!confirm('Generate a local image for scene '+scene.scene_number+'? This may take several minutes.'))return;
           generate.disabled=true;try{const result=await request('orchestrator/scene_image.php',{scene_id:Number(scene.id),action:'generate',confirmation:'GENERATE_SCENE_IMAGE'});message.textContent='Generated '+result.filename+'; inspect local PNG before approving.';viewScenes.click();}
           catch(e){message.textContent=e.message;generate.disabled=false;}
          });section.append(generate);
         }
         if(scene.image_status==='generated'){
          const approveImage=document.createElement('button');approveImage.type='button';approveImage.textContent='Approve Inspected Image';
          approveImage.addEventListener('click',async()=>{if(!confirm('Have you inspected '+scene.image_filename+' on disk and approved its content?'))return;
           try{await request('orchestrator/scene_image.php',{scene_id:Number(scene.id),action:'approve',confirmation:'APPROVE_SCENE_IMAGE'});message.textContent='Image approved';viewScenes.click();}
           catch(e){message.textContent=e.message;}
          });section.append(approveImage);
         }
        }
        wrap.append(section);
       }line.append(wrap);
      }catch(e){message.textContent=e.message;}
     });line.append(viewScenes);
     const stageScenes=document.createElement('button');stageScenes.type='button';stageScenes.textContent='Stage All Approved Scene Images';
     stageScenes.addEventListener('click',async()=>{if(!confirm('Stage all approved scene images into a pending-review media job?'))return;
      try{const result=await request('orchestrator/script_to_media.php',{task_id:Number(task.id),use_approved_scenes:true,confirmation:'STAGE_APPROVED_SCRIPT'});message.textContent='Media job #'+result.media_job_id+' staged; separate media approval required.';}
      catch(e){message.textContent=e.message;}
     });line.append(stageScenes);
     const stage=document.createElement('button');stage.type='button';stage.textContent='Stage Approved Script to Media';
     stage.addEventListener('click',async()=>{
      const imageText=prompt('Enter existing staged image filenames, comma separated (1–30):');
      if(!imageText)return;
      const images=imageText.split(',').map(x=>x.trim()).filter(Boolean);
      if(!images.length||images.length>30){message.textContent='Select 1–30 image filenames';return;}
      if(!confirm('Stage approved script #'+task.id+' as a pending-review media job?'))return;
      try{const result=await request('orchestrator/script_to_media.php',{task_id:Number(task.id),images,captions:[],confirmation:'STAGE_APPROVED_SCRIPT'});
       message.textContent='Media job #'+result.media_job_id+' staged pending separate media approval.';
      }catch(e){message.textContent='Media staging unavailable: '+e.message;}
     });line.append(stage);
    }
    const revise=document.createElement('button');revise.type='button';revise.textContent='Revise Rejected Draft';
    revise.addEventListener('click',async()=>{
     const feedback=prompt('Only rejected quality reviews can be revised. Enter concrete correction feedback:');
     if(!feedback||!feedback.trim())return;
     if(!confirm('Queue one revised draft for task #'+task.id+'?'))return;
     try{const result=await request('orchestrator/quality_revise.php',{task_id:Number(task.id),feedback:feedback.trim(),confirmation:'REVISE_REJECTED'});
      message.textContent='Revision task #'+result.revision_task_id+' queued.';await refresh();
     }catch(e){message.textContent='Revision unavailable: '+e.message;}
    });line.append(revise);
    const scan=document.createElement('button');scan.type='button';scan.textContent='Quality Scan';
    scan.addEventListener('click',async()=>{scan.disabled=true;try{
     const data=await request('orchestrator/quality.php',{task_id:Number(task.id)});
     const pre=document.createElement('pre');pre.textContent=JSON.stringify(data.report,null,2);line.append(pre);
     const approve=document.createElement('button');approve.textContent='Approve Quality';
     const reject=document.createElement('button');reject.textContent='Reject Quality';
     for(const [button,decision] of [[approve,'approved'],[reject,'rejected']]){
      button.addEventListener('click',async()=>{if(!confirm('Record human quality decision: '+decision+'? This does not publish.'))return;
       try{await request('orchestrator/quality_decision.php',{task_id:Number(task.id),decision,confirmation:'REVIEW_QUALITY'});message.textContent='Quality '+decision+' for task #'+task.id;approve.disabled=true;reject.disabled=true;}
       catch(e){message.textContent=e.message;}
      });line.append(button);
     }
    }catch(e){message.textContent=e.message;scan.disabled=false;}});line.append(scan);
   }
   if(task.status==='failed'){
    const retry=document.createElement('button');retry.type='button';retry.textContent='Retry Failed Task';
    retry.addEventListener('click',async()=>{
     if(!window.confirm('Requeue failed task #'+task.id+'? Retry limits apply.'))return;
     retry.disabled=true;
     try{const result=await request('orchestrator/retry.php',{task_id:Number(task.id),confirmation:'RETRY_TASK'});message.textContent='Task #'+result.task_id+' requeued. Run Next Task to execute.';await refresh();}
     catch(error){message.textContent='Retry failed: '+error.message;retry.disabled=false;}
    });line.append(retry);
   }
  }
 }catch(error){tasks.textContent='Error: '+error.message+' (migration 005 required)';}
}
// Keep the same UUID for a retry of the same form payload after a network error.
let plannerPending=null;
form.addEventListener('submit',async event=>{
 event.preventDefault();message.textContent='Queueing...';
 const data=new FormData(form);
 const payload={project_id:Number(data.get('project_id')),topic:String(data.get('topic')).trim(),format:String(data.get('format'))};
 const fingerprint=JSON.stringify(payload);
 if(!plannerPending||plannerPending.fingerprint!==fingerprint){
  if(!globalThis.crypto||typeof globalThis.crypto.randomUUID!=='function'){message.textContent='Secure browser UUID support required';return;}
  plannerPending={fingerprint,key:globalThis.crypto.randomUUID()};
 }
 try{
  const result=await request('orchestrator/index.php',{...payload,idempotency_key:plannerPending.key});
  message.textContent='Task #'+result.task_id+(result.idempotent_replay?' already exists (safe retry).':' queued; not executed yet.');
  plannerPending=null;
  await refresh();
 }catch(error){message.textContent='Error: '+error.message+' · Retry unchanged form to reuse request ID.';}
});
document.getElementById('run').addEventListener('click',async()=>{
 if(!window.confirm('Run one queued agent task locally? Draft handoffs may queue the next agent. No video will be uploaded.'))return;
 message.textContent='Running...';
 try{const result=await request('orchestrator/run_once.php',{});message.textContent=result.status==='idle'?'No queued tasks.':'Task #'+result.task_id+': '+result.status;await refresh();}
 catch(error){message.textContent='Error: '+error.message;}
});
document.getElementById('refresh').addEventListener('click',refresh);refresh();
