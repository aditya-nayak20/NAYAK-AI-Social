// Phase 65 — manual private YouTube metadata preparation; no upload.
async function renderYoutubeMetadataEditor(projectId){
 const host=document.getElementById('video-youtube-metadata');host.replaceChildren();
 const heading=document.createElement('h3');heading.textContent='YouTube metadata editor — private preparation';host.append(heading);
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/project_youtube_metadata.php?project_id='+encodeURIComponent(projectId),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Metadata unavailable');
  if(!data.videos.length){const p=document.createElement('p');p.textContent='No final-approved rendered YouTube videos for this project.';host.append(p);return;}
  for(const item of data.videos){
   const panel=document.createElement('article');panel.className='card';
   const title=document.createElement('h4');title.textContent='Job #'+item.media_job_id+' · '+item.channel_name;panel.append(title);
   const label=(name,control)=>{const l=document.createElement('label');l.textContent=name;panel.append(l,control);};
   const name=document.createElement('input');name.type='text';name.maxLength=100;name.value=item.title||item.project_title||'';label('YouTube title (3–100 characters)',name);
   const description=document.createElement('textarea');description.maxLength=5000;description.rows=5;description.value=item.description||'';label('Description (max 5000 characters)',description);
   const tags=document.createElement('input');tags.type='text';let existing=[];try{existing=JSON.parse(item.tags_json||'[]');if(!Array.isArray(existing))existing=[];}catch(_){}
   tags.value=existing.join(', ');label('Tags (comma-separated; max 15, 30 characters each)',tags);
   const status=document.createElement('p');status.textContent='Current: '+(item.status||'not saved')+' · OAuth connection: '+(Number(item.oauth_connected)?'recorded':'missing')+' · Privacy: private only';panel.append(status);
   for(const ready of [false,true]){
    const button=document.createElement('button');button.type='button';button.textContent=ready?'Save and mark ready (private only)':'Save metadata draft';
    button.addEventListener('click',async()=>{
     if(videoBusy)return;
     const list=tags.value.split(',').map(t=>t.trim()).filter(Boolean);
     if(name.value.trim().length<3||name.value.trim().length>100||description.value.trim().length>5000||list.length>15||list.some(t=>t.length>30)){videoStatus.textContent='Invalid title, description or tags.';return;}
     if(ready&&(!Number(item.oauth_connected)||!Number(item.enabled))){videoStatus.textContent='Connect and enable the matching channel before marking ready.';return;}
     if(!window.confirm((ready?'Mark private preparation ready':'Save draft')+' for job #'+item.media_job_id+'? No upload will occur.'))return;
     const token=window.prompt('Enter local APP_WRITE_TOKEN (not saved):');if(!token)return;
     videoBusy=true;button.disabled=true;videoStatus.textContent='Saving YouTube metadata...';
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/youtube_preparations.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({media_job_id:Number(item.media_job_id),title:name.value.trim(),description:description.value.trim(),tags:list,ready,confirmation:'SAVE_PRIVATE_YOUTUBE_PREPARATION'}),cache:'no-store'});
      const result=await response.json();if(!response.ok)throw Error(result.error||'Save rejected');
      await renderYoutubeMetadataEditor(projectId);await renderProjectPublishingReadiness(projectId);
      videoStatus.textContent='Metadata saved as '+result.status+'. No upload performed.';
     }catch(error){videoStatus.textContent='Metadata save failed: '+error.message;button.disabled=false;}
     finally{videoBusy=false;}
    });panel.append(button);
   }
   host.append(panel);
  }
 }catch(error){host.textContent='Metadata editor unavailable: '+error.message;}
}
